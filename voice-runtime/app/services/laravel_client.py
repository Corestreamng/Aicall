import hmac
import hashlib
import json
import time
from typing import Dict, Any, Optional
import httpx
from app.config import settings

class LaravelClient:
    """Secure signed HTTP client communicating with Laravel Control Plane."""

    def __init__(self, base_url: Optional[str] = None, secret: Optional[str] = None):
        self.base_url = (base_url or settings.laravel_api_base_url).rstrip("/")
        self.secret = secret or settings.webhook_secret

    def _generate_signature(self, payload_str: str, timestamp: int) -> str:
        """Create HMAC-SHA256 signature for tamper-proofing."""
        message = f"{timestamp}.{payload_str}".encode("utf-8")
        return hmac.new(self.secret.encode("utf-8"), message, hashlib.sha256).hexdigest()

    async def send_chat_turn(
        self,
        principal_id: int,
        message: str,
        call_id: Optional[int] = None,
        campaign_id: Optional[int] = None,
        turn_number: int = 1,
        strikes: int = 0,
        language: str = "en"
    ) -> Dict[str, Any]:
        """Call Laravel /api/v1/chat/turn for grounding, verification and policy enforcement."""
        payload = {
            "principal_id": principal_id,
            "message": message,
            "call_id": call_id,
            "campaign_id": campaign_id,
            "turn_number": turn_number,
            "strikes": strikes,
            "language": language,
        }

        payload_str = json.dumps(payload)
        timestamp = int(time.time())
        signature = self._generate_signature(payload_str, timestamp)

        headers = {
            "Content-Type": "application/json",
            "X-Voice-Signature": signature,
            "X-Voice-Timestamp": str(timestamp),
        }

        url = f"{self.base_url}/chat/turn"
        try:
            async with httpx.AsyncClient(timeout=8.0) as client:
                response = await client.post(url, headers=headers, content=payload_str)
                if response.status_code == 200:
                    return response.json()
                return {
                    "answer": "I don't have confirmed information on that. I can ask the team to call you back with an accurate answer. Would you like that?",
                    "answerable": False,
                    "used_sources": [],
                    "escalate": False,
                    "end_call": False,
                    "strikes": strikes,
                }
        except Exception as e:
            # Fallback gracefully under connection error
            return {
                "answer": "I don't have confirmed information on that. I can ask the team to call you back with an accurate answer. Would you like that?",
                "answerable": False,
                "used_sources": [],
                "escalate": True,
                "end_call": False,
                "strikes": strikes,
            }
