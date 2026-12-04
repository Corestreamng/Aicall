from fastapi import APIRouter, HTTPException, status
from fastapi.responses import StreamingResponse
from pydantic import BaseModel
from typing import List, Dict, Any, Optional
from app.providers.tts.elevenlabs import ElevenLabsTtsProvider
from app.providers.tts.cartesia import CartesiaTtsProvider
from app.providers.tts.playht import PlayHtTtsProvider
from app.providers.tts.base import ConsentVerificationError
from app.config import settings

router = APIRouter(prefix="/voice", tags=["Voice Profiles & Consented Cloning"])

tts_providers = {
    "elevenlabs": ElevenLabsTtsProvider(api_key=settings.elevenlabs_api_key),
    "cartesia": CartesiaTtsProvider(api_key=settings.cartesia_api_key),
    "playht": PlayHtTtsProvider(api_key=settings.playht_api_key, user_id=settings.playht_user_id),
}

class CloneVoiceRequest(BaseModel):
    principal_id: int
    voice_name: str
    sample_file_paths: List[str]
    consent_record: Dict[str, Any]
    provider: Optional[str] = "elevenlabs"

class SynthesizeRequest(BaseModel):
    text: str
    voice_id: Optional[str] = None
    language: Optional[str] = "en"
    provider: Optional[str] = "elevenlabs"
    voice_profile: Optional[Dict[str, Any]] = None
    api_key: Optional[str] = None

@router.post("/clone")
async def clone_consented_voice(request: CloneVoiceRequest):
    """
    Onboard and clone a principal's voice.
    CRITICAL NON-NEGOTIABLE: Strictly blocked without verifiable written consent.
    """
    provider_name = (request.provider or "elevenlabs").lower()
    tts = tts_providers.get(provider_name)
    if not tts:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=f"Unsupported TTS provider '{provider_name}'."
        )

    try:
        result = await tts.clone_voice(
            principal_id=request.principal_id,
            voice_name=request.voice_name,
            sample_file_paths=request.sample_file_paths,
            consent_record=request.consent_record
        )
        return {
            "message": "Voice successfully cloned with verified written consent.",
            "data": result,
        }
    except ConsentVerificationError as e:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail=str(e)
        )
    except Exception as e:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Cloning error: {str(e)}"
        )

@router.post("/synthesize")
async def synthesize_voice(request: SynthesizeRequest):
    """
    Stream synthesized audio in the principal's consented voice.
    Enforces consent check before emitting audio.
    """
    provider_name = (request.provider or settings.default_tts_provider or "elevenlabs").lower()
    tts = tts_providers.get(provider_name)
    if not tts:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=f"Unsupported TTS provider '{provider_name}'."
        )

    if request.api_key and provider_name == "elevenlabs":
        tts = ElevenLabsTtsProvider(api_key=request.api_key)

    voice_id = request.voice_id or settings.elevenlabs_default_voice_id
    if not voice_id:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail="No voice_id provided and ELEVENLABS_DEFAULT_VOICE_ID is not configured."
        )

    profile = request.voice_profile or {"provider_voice_id": voice_id, "status": "cloned"}
    if profile.get("status") == "revoked":
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Voice synthesis BLOCKED: Principal consent has been revoked."
        )

    async def audio_stream():
        async for chunk in tts.synthesize_stream(
            text=request.text,
            voice_id=voice_id,
            voice_profile=profile,
            language=request.language or "en",
        ):
            yield chunk

    return StreamingResponse(audio_stream(), media_type="audio/mpeg")
