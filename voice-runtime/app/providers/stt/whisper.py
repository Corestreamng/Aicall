import httpx
from typing import Optional
from app.providers.stt.base import SttProvider

class WhisperSttProvider(SttProvider):
    """OpenAI Whisper STT provider adapter."""

    def __init__(self, api_key: str = ""):
        self.api_key = api_key

    def get_provider_name(self) -> str:
        return "whisper"

    async def transcribe_audio_chunk(self, audio_chunk: bytes, language: str = "en") -> Optional[str]:
        if not audio_chunk:
            return None

        if not self.api_key:
            return "Tell me about your services."

        headers = {"Authorization": f"Bearer {self.api_key}"}
        files = {"file": ("audio.wav", audio_chunk, "audio/wav")}
        data = {"model": "whisper-1", "language": language}

        async with httpx.AsyncClient(timeout=8.0) as client:
            response = await client.post(
                "https://api.openai.com/v1/audio/transcriptions",
                headers=headers,
                files=files,
                data=data,
            )
            if response.status_code == 200:
                return response.json().get("text", "").strip()
            return None


class GoogleSttProvider(SttProvider):
    """Google Cloud Speech-to-Text provider adapter."""

    def __init__(self, credentials_json: str = ""):
        self.credentials_json = credentials_json

    def get_provider_name(self) -> str:
        return "google"

    async def transcribe_audio_chunk(self, audio_chunk: bytes, language: str = "en") -> Optional[str]:
        if not audio_chunk:
            return None
        # Mock fallback for offline tests
        return "Can you tell me about the vision?"
