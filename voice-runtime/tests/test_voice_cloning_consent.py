import pytest
from app.providers.tts.elevenlabs import ElevenLabsTtsProvider
from app.providers.tts.cartesia import CartesiaTtsProvider
from app.providers.tts.playht import PlayHtTtsProvider
from app.providers.tts.base import ConsentVerificationError

@pytest.mark.asyncio
async def test_cloning_is_strictly_blocked_without_all_verified_consent_fields():
    provider = ElevenLabsTtsProvider()

    # Missing verified_by and verified_at
    incomplete_consent = {
        "consent_document_path": "s3://bucket/consents/signed_form.pdf",
        "consent_signed_by": "Senator Adebayo",
        "consent_signed_at": "2026-11-09T10:00:00Z",
        "status": "pending_verification",
    }

    with pytest.raises(ConsentVerificationError) as exc_info:
        await provider.clone_voice(
            principal_id=1,
            voice_name="Senator Adebayo",
            sample_file_paths=["sample1.wav"],
            consent_record=incomplete_consent
        )
    assert "Missing mandatory consent field" in str(exc_info.value)

@pytest.mark.asyncio
async def test_cloning_is_blocked_if_status_is_pending_or_revoked():
    provider = CartesiaTtsProvider()

    revoked_consent = {
        "consent_document_path": "s3://bucket/consents/signed_form.pdf",
        "consent_signed_by": "Senator Adebayo",
        "consent_signed_at": "2026-11-09T10:00:00Z",
        "consent_verified_by": 5,
        "consent_verified_at": "2026-11-09T11:00:00Z",
        "status": "revoked",
    }

    with pytest.raises(ConsentVerificationError) as exc_info:
        await provider.clone_voice(
            principal_id=1,
            voice_name="Senator Adebayo",
            sample_file_paths=["sample1.wav"],
            consent_record=revoked_consent
        )
    assert "Must be 'verified' by compliance" in str(exc_info.value)

@pytest.mark.asyncio
async def test_cloning_succeeds_with_verified_consent():
    provider = ElevenLabsTtsProvider()

    valid_consent = {
        "consent_document_path": "s3://bucket/consents/signed_form.pdf",
        "consent_signed_by": "Senator Adebayo",
        "consent_signed_at": "2026-11-09T10:00:00Z",
        "consent_verified_by": 5,
        "consent_verified_at": "2026-11-09T11:00:00Z",
        "status": "verified",
    }

    result = await provider.clone_voice(
        principal_id=1,
        voice_name="Senator Adebayo",
        sample_file_paths=["sample1.wav"],
        consent_record=valid_consent
    )

    assert result["status"] == "cloned"
    assert "provider_voice_id" in result
    assert "audit_metadata" in result
    assert result["audit_metadata"]["verified_by"] == 5
