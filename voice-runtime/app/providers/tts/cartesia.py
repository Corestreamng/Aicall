import time
import hashlib
from typing import AsyncGenerator, Dict, Any, List
from app.providers.tts.base import TtsProvider, ConsentVerificationError

class CartesiaTtsProvider(TtsProvider):
    """Cartesia Sonic ultra-low-latency streaming TTS provider."""

    def __init__(self, api_key: str = ""):
        self.api_key = api_key

    def get_provider_name(self) -> str:
        return "cartesia"

    async def clone_voice(
        self,
        principal_id: int,
        voice_name: str,
        sample_file_paths: List[str],
        consent_record: Dict[str, Any]
    ) -> Dict[str, Any]:
        self.validate_consent(consent_record)

        watermark_token = hashlib.sha256(
            f"cartesia-{principal_id}-{consent_record['consent_signed_by']}-{time.time()}".encode()
        ).hexdigest()

        return {
            "provider": "cartesia",
            "provider_voice_id": f"cartesia_v_{principal_id}",
            "status": "cloned",
            "watermark_hash": watermark_token,
            "audit_metadata": {
                "cloned_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
                "verified_by": consent_record.get("consent_verified_by"),
                "watermark": watermark_token,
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

        # Stream simulated PCM chunks
        pcm_chunk = b"\x00\x02" * 160
        for _ in range(4):
            yield pcm_chunk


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
                "cloned_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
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
