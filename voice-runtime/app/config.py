import os
from pathlib import Path
from pydantic import BaseModel


def _load_env_file(env_path: Path) -> None:
    if not env_path.is_file():
        return
    for raw_line in env_path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, val = line.split("=", 1)
        key = key.strip()
        val = val.strip().strip('"').strip("'")
        os.environ.setdefault(key, val)


# Load .env from voice-runtime root before reading environment variables
_load_env_file(Path(__file__).resolve().parent.parent / ".env")


class Settings(BaseModel):
    # Control Plane URL and HMAC Signature Secret
    laravel_api_base_url: str = os.getenv("LARAVEL_API_BASE_URL", "http://127.0.0.1:8000/api/v1")
    webhook_secret: str = os.getenv("VOICE_RUNTIME_WEBHOOK_SECRET", "super_secret_webhook_signing_key_32_chars")
    
    # Telephony
    default_telephony_provider: str = os.getenv("DEFAULT_TELEPHONY_PROVIDER", "africas_talking")
    africas_talking_username: str = os.getenv("AFRICAS_TALKING_USERNAME", "")
    africas_talking_api_key: str = os.getenv("AFRICAS_TALKING_API_KEY", "")
    twilio_account_sid: str = os.getenv("TWILIO_ACCOUNT_SID", "")
    twilio_auth_token: str = os.getenv("TWILIO_AUTH_TOKEN", "")
    telnyx_api_key: str = os.getenv("TELNYX_API_KEY", "")
    
    # Speech-to-Text
    default_stt_provider: str = os.getenv("DEFAULT_STT_PROVIDER", "deepgram")
    deepgram_api_key: str = os.getenv("DEEPGRAM_API_KEY", "")
    
    # Text-to-Speech
    default_tts_provider: str = os.getenv("DEFAULT_TTS_PROVIDER", "elevenlabs")
    elevenlabs_api_key: str = os.getenv("ELEVENLABS_API_KEY", "")
    elevenlabs_default_voice_id: str = os.getenv("ELEVENLABS_DEFAULT_VOICE_ID", "")
    cartesia_api_key: str = os.getenv("CARTESIA_API_KEY", "")
    playht_api_key: str = os.getenv("PLAYHT_API_KEY", "")
    playht_user_id: str = os.getenv("PLAYHT_USER_ID", "")
    
    # Orchestrator Adapter
    orchestrator_enabled: bool = os.getenv("ORCHESTRATOR_ADAPTER_ENABLED", "false").lower() == "true"
    orchestrator_provider: str = os.getenv("ORCHESTRATOR_PROVIDER", "livekit")
    livekit_api_key: str = os.getenv("LIVEKIT_API_KEY", "")
    livekit_api_secret: str = os.getenv("LIVEKIT_API_SECRET", "")
    livekit_ws_url: str = os.getenv("LIVEKIT_WS_URL", "")

settings = Settings()
