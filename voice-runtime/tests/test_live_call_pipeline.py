import pytest
from app.providers.stt.deepgram import DeepgramSttProvider
from app.providers.tts.elevenlabs import ElevenLabsTtsProvider
from app.services.call_session import CallSession
from app.services.laravel_client import LaravelClient
from app.services.live_call_pipeline import LiveCallPipeline

class MockLaravelClient(LaravelClient):
    async def send_chat_turn(self, **kwargs):
        return {
            "answer": "Governor Kayode is focused on community road development.",
            "answerable": True,
            "used_sources": ["chunk:1"],
            "escalate": False,
            "end_call": False,
            "strikes": 0,
        }

@pytest.mark.asyncio
async def test_live_call_pipeline_streaming_turn():
    stt = DeepgramSttProvider()
    tts = ElevenLabsTtsProvider()
    mock_laravel = MockLaravelClient()

    pipeline = LiveCallPipeline(stt, tts, mock_laravel)

    session = CallSession(
        call_id="call_test_1",
        principal_id=1,
        voice_profile={"provider_voice_id": "v_123", "status": "cloned"}
    )

    audio_chunks_received = []
    sample_caller_audio = b"\x00\x01" * 8000  # 16000 bytes

    async for chunk in pipeline.process_user_speech(session, sample_caller_audio):
        audio_chunks_received.append(chunk)

    assert len(audio_chunks_received) > 0
    assert session.turn_number == 2
