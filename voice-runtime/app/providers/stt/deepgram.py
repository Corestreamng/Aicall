import httpx
from typing import Optional
from app.providers.stt.base import SttProvider

class DeepgramSttProvider(SttProvider):
    """Deepgram low-latency Speech-to-Text provider adapter."""

    def __init__(self, api_key: str = ""):
        self.api_key = api_key

    def get_provider_name(self) -> str:
        return "deepgram"

    async def transcribe_audio_chunk(self, audio_chunk: bytes, language: str = "en") -> Optional[str]:
        if not audio_chunk:
            return None

        # If API key is missing, provide deterministic mock for testing
        if not self.api_key:
            return "Hello, I am asking about your community programs."

        headers = {
            "Authorization": f"Token {self.api_key}",
            "Content-Type": "audio/raw;encoding=linear16;sample_rate=16000",
        }
        params = {
            "model": "nova-2",
            "language": language if language in ["en", "ha", "yo", "ig"] else "en",
            "smart_format": "true",
            "punctuate": "true",
        }

        async with httpx.AsyncClient(timeout=5.0) as client:
            response = await client.post(
                "https://api.deepgram.com/v1/listen",
                headers=headers,
                params=params,
                content=audio_chunk,
            )
            if response.status_code == 200:
                data = response.json()
                transcript = (
                    data.get("results", {})
                    .get("channels", [{}])[0]
                    .get("alternatives", [{}])[0]
                    .get("transcript", "")
                )
                return transcript.strip() if transcript else None
            return None
