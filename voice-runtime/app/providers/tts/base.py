from abc import ABC, abstractmethod
from typing import AsyncGenerator, Dict, Any, Optional

class ConsentVerificationError(Exception):
    """Raised when voice cloning or synthesis is attempted without verified written consent."""
    pass

class TtsProvider(ABC):
    """Text-to-Speech provider abstraction with strictly enforced written consent validation."""

    @abstractmethod
    def get_provider_name(self) -> str:
        """Return provider identifier (e.g. elevenlabs, cartesia, playht)."""
        pass

    @abstractmethod
    async def synthesize_stream(
        self,
        text: str,
        voice_id: str,
        voice_profile: Dict[str, Any],
        language: str = "en"
    ) -> AsyncGenerator[bytes, None]:
        """Stream synthesized audio chunks in the cloned voice."""
        pass

    @abstractmethod
    async def clone_voice(
        self,
        principal_id: int,
        voice_name: str,
        sample_file_paths: list[str],
        consent_record: Dict[str, Any]
    ) -> Dict[str, Any]:
        """
        Clone the voice from clean samples.
        CRITICAL NON-NEGOTIABLE: Strictly blocked unless consent_record contains:
        - consent_document_path (str)
        - consent_signed_by (str)
        - consent_signed_at (str / timestamp)
        - consent_verified_by (int / user id)
        - consent_verified_at (str / timestamp)
        - status == 'verified'
        """
        pass

    def validate_consent(self, consent_record: Dict[str, Any]) -> None:
        """Validate that all written consent fields are present and verified before cloning."""
        required_fields = [
            "consent_document_path",
            "consent_signed_by",
            "consent_signed_at",
            "consent_verified_by",
            "consent_verified_at",
        ]

        for field in required_fields:
            if not consent_record.get(field):
                raise ConsentVerificationError(
                    f"Consented voice cloning BLOCKED: Missing mandatory consent field '{field}'."
                )

        status = consent_record.get("status")
        if status not in ["verified", "cloned"]:
            raise ConsentVerificationError(
                f"Consented voice cloning BLOCKED: Consent status is '{status}'. Must be 'verified' by compliance."
            )
