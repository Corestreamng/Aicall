import json
from fastapi import APIRouter, WebSocket, WebSocketDisconnect, Query
from app.providers.telephony.africas_talking import AfricasTalkingTelephonyProvider
from app.providers.telephony.twilio import TwilioTelephonyProvider
from app.providers.telephony.telnyx import TelnyxTelephonyProvider
from app.providers.stt.deepgram import DeepgramSttProvider
from app.providers.tts.elevenlabs import ElevenLabsTtsProvider
from app.services.call_session import CallSession
from app.services.laravel_client import LaravelClient
from app.services.live_call_pipeline import LiveCallPipeline
from app.config import settings

router = APIRouter(tags=["WebSocket"])

telephony_providers = {
    "africas_talking": AfricasTalkingTelephonyProvider(),
    "twilio": TwilioTelephonyProvider(),
    "telnyx": TelnyxTelephonyProvider(),
}

# Default instances
stt_provider = DeepgramSttProvider(api_key=settings.deepgram_api_key)
tts_provider = ElevenLabsTtsProvider(api_key=settings.elevenlabs_api_key)
laravel_client = LaravelClient()
pipeline = LiveCallPipeline(stt_provider, tts_provider, laravel_client)

@router.websocket("/ws/call/{call_id}")
async def websocket_call_endpoint(
    websocket: WebSocket,
    call_id: str,
    provider: str = Query("twilio"),
    principal_id: int = Query(1)
):
    """
    Bi-directional real-time audio WebSocket stream.
    Receives carrier media packets and streams synthesized audio frames back.
    """
    await websocket.accept()
    telephony = telephony_providers.get(provider.lower(), telephony_providers["twilio"])

    session = CallSession(
        call_id=call_id,
        principal_id=principal_id,
        stream_sid="",
        voice_profile={
            "provider_voice_id": settings.elevenlabs_default_voice_id or "default",
            "status": "cloned",
        }
    )

    try:
        while session.is_active:
            message_text = await websocket.receive_text()
            data = json.loads(message_text)

            event = data.get("event")

            if event == "start":
                session.stream_sid = data.get("start", {}).get("streamSid", call_id)

            elif event == "media":
                audio_bytes = telephony.decode_media_message(data)
                if audio_bytes:
                    session.append_audio(audio_bytes)

                    # When speech activity or buffer threshold is reached (~1 second)
                    if len(session.audio_in_buffer) >= 16000:
                        buffer_to_process = session.get_and_clear_audio()
                        
                        async for tts_chunk in pipeline.process_user_speech(session, buffer_to_process):
                            out_msg = telephony.encode_media_message(tts_chunk, session.stream_sid)
                            await websocket.send_text(json.dumps(out_msg))

            elif event == "stop":
                session.terminate()
                break

    except WebSocketDisconnect:
        session.terminate()
    except Exception:
        session.terminate()
