import base64
from typing import Dict, Any, Optional
from app.providers.telephony.base import TelephonyProvider

class AfricasTalkingTelephonyProvider(TelephonyProvider):
    """Africa's Talking voice API provider adapter."""

    def get_provider_name(self) -> str:
        return "africas_talking"

    def parse_incoming_webhook(self, headers: Dict[str, str], payload: Dict[str, Any]) -> Dict[str, Any]:
        return {
            "call_id": payload.get("sessionId", payload.get("call_id", "")),
            "caller_phone": payload.get("callerNumber", payload.get("caller_phone", "")),
            "callee_phone": payload.get("destinationNumber", payload.get("callee_phone", "")),
            "direction": "inbound" if payload.get("direction") == "inbound" else "outbound",
            "provider_session_id": payload.get("sessionId", ""),
        }

    def generate_streaming_response(self, call_id: str, websocket_url: str) -> str:
        # Africa's Talking Voice XML response pointing to media stream
        return f"""<?xml version="1.0" encoding="UTF-8"?>
<Response>
    <Say>Connecting to AI voice assistant.</Say>
    <MediaStream url="{websocket_url}" sessionId="{call_id}" />
</Response>"""

    def decode_media_message(self, message: Dict[str, Any]) -> Optional[bytes]:
        # Decode base64 payload from Africa's Talking media stream packet
        if message.get("event") == "media" and "media" in message:
            payload = message["media"].get("payload", "")
            return base64.b64decode(payload)
        return None

    def encode_media_message(self, audio_bytes: bytes, stream_sid: str) -> Dict[str, Any]:
        return {
            "event": "media",
            "streamSid": stream_sid,
            "media": {
                "payload": base64.b64encode(audio_bytes).decode("ascii"),
            },
        }
