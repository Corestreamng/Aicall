import time
from typing import AsyncGenerator, Dict, Any, Optional
from app.providers.stt.base import SttProvider
from app.providers.tts.base import TtsProvider
from app.services.call_session import CallSession
from app.services.laravel_client import LaravelClient

class LiveCallPipeline:
    """
    Sub-second live call turn loop:
    Audio In -> STT -> Laravel Grounding & Guardrails -> TTS Stream -> Audio Out
    """

    def __init__(
        self,
        stt_provider: SttProvider,
        tts_provider: TtsProvider,
        laravel_client: LaravelClient
    ):
        self.stt = stt_provider
        self.tts = tts_provider
        self.laravel = laravel_client

    async def process_user_speech(
        self,
        session: CallSession,
        audio_bytes: bytes
    ) -> AsyncGenerator[bytes, None]:
        """Process incoming speech buffer and stream synthesized audio response chunks."""
        start_time = time.time()

        # 1. Speech-to-Text (STT)
        transcript = await self.stt.transcribe_audio_chunk(audio_bytes, language=session.language)
        if not transcript or not transcript.strip():
            return

        stt_duration = round((time.time() - start_time) * 1000)

        # 2. Control Plane Grounding & Safety Verification (Laravel)
        chat_start = time.time()
        chat_result = await self.laravel.send_chat_turn(
            principal_id=session.principal_id,
            message=transcript,
            call_id=int(session.call_id) if session.call_id.isdigit() else None,
            campaign_id=session.campaign_id,
            turn_number=session.turn_number,
            strikes=session.strikes,
            language=session.language,
        )
        chat_duration = round((time.time() - chat_start) * 1000)

        spoken_answer = chat_result.get("answer", "")
        new_strikes = chat_result.get("strikes", session.strikes)
        session.next_turn(new_strikes=new_strikes)

        # Check call termination signals
        if chat_result.get("end_call"):
            session.terminate()

        if not spoken_answer:
            return

        # 3. Consented TTS Streaming (Audio Out)
        voice_id = session.voice_profile.get("provider_voice_id", "default_voice")
        tts_start = time.time()
        first_frame_emitted = False

        async for audio_chunk in self.tts.synthesize_stream(
            text=spoken_answer,
            voice_id=voice_id,
            voice_profile=session.voice_profile,
            language=session.language,
        ):
            if not first_frame_emitted:
                total_latency_to_first_audio = round((time.time() - start_time) * 1000)
                first_frame_emitted = True
            yield audio_chunk
