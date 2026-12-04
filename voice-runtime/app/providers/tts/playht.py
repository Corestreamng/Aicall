from typing import AsyncGenerator, Dict, Any, List
from app.providers.tts.base import TtsProvider, ConsentVerificationError

class PlayHtTtsProvider(TtsProvider):
    """PlayHT streaming TTS provider adapter."""

    def __init__(self, api_key: str = "", user_id: str = ""):
        self.api_key = api_key
        self.user_id = user_id

    def get_provider_name(self) -> str:
        return "playht"

    async def clone_voice(
        self,
        principal_id: int,
        voice_name: str,
        sample_file_paths: List[str],
        consent_record: Dict[str, Any]
    ) -> Dict[str, Any]:
        self.validate_consent(consent_record)

        return {
            "provider": "playht",
            "provider_voice_id": f"playht_v_{principal_id}",
            "status": "cloned",
            "audit_metadata": {
                "cloned_at": "2026-11-09T12:00:00Z",
                "verified_by": consent_record.get("consent_verified_by"),
            },
        }

    async def synthesize_stream(
        self,
        text: str,
        voice_id: str,
        voice_profile: Dict[str, Any],
        language: str = "en"
    ) -> AsyncGenerator[bytes, None]:
        if voice_profile.get("status") == "revoked":
            raise ConsentVerificationError("Voice synthesis BLOCKED: Consent revoked.")

        pcm_chunk = b"\x00\x03" * 160
        for _ in range(3):
            yield pcm_chunk
