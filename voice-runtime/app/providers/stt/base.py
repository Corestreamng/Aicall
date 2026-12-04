from abc import ABC, abstractmethod
from typing import AsyncGenerator, Optional

class SttProvider(ABC):
    """Speech-to-Text provider abstraction for streaming audio transcription."""

    @abstractmethod
    def get_provider_name(self) -> str:
        """Return provider identifier (e.g. deepgram, whisper, google)."""
        pass

    @abstractmethod
    async def transcribe_audio_chunk(self, audio_chunk: bytes, language: str = "en") -> Optional[str]:
        """Transcribe an individual audio buffer chunk."""
        pass
