import base64
from typing import Dict, Any, Optional
from app.providers.telephony.base import TelephonyProvider

class TwilioTelephonyProvider(TelephonyProvider):
    """Twilio Media Streams voice adapter."""

    def get_provider_name(self) -> str:
        return "twilio"

    def parse_incoming_webhook(self, headers: Dict[str, str], payload: Dict[str, Any]) -> Dict[str, Any]:
        direction = "inbound" if payload.get("Direction") == "inbound" else "outbound"
        return {
            "call_id": payload.get("CallSid", payload.get("call_id", "")),
            "caller_phone": payload.get("From", payload.get("caller_phone", "")),
            "callee_phone": payload.get("To", payload.get("callee_phone", "")),
            "direction": direction,
            "provider_session_id": payload.get("CallSid", ""),
        }

    def generate_streaming_response(self, call_id: str, websocket_url: str) -> str:
        # Standard TwiML Connect Stream
        return f"""<?xml version="1.0" encoding="UTF-8"?>
<Response>
    <Connect>
        <Stream url="{websocket_url}">
            <Parameter name="call_id" value="{call_id}" />
        </Stream>
    </Connect>
</Response>"""

    def decode_media_message(self, message: Dict[str, Any]) -> Optional[bytes]:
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
