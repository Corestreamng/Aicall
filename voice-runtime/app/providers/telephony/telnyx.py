import base64
from typing import Dict, Any, Optional
from app.providers.telephony.base import TelephonyProvider

class TelnyxTelephonyProvider(TelephonyProvider):
    """Telnyx Call Control / TeXML streaming adapter."""

    def get_provider_name(self) -> str:
        return "telnyx"

    def parse_incoming_webhook(self, headers: Dict[str, str], payload: Dict[str, Any]) -> Dict[str, Any]:
        data = payload.get("data", payload)
        payload_data = data.get("payload", data)
        return {
            "call_id": payload_data.get("call_control_id", payload_data.get("call_leg_id", "")),
            "caller_phone": payload_data.get("from", ""),
            "callee_phone": payload_data.get("to", ""),
            "direction": "inbound" if payload_data.get("direction") == "incoming" else "outbound",
            "provider_session_id": payload_data.get("call_session_id", ""),
        }

    def generate_streaming_response(self, call_id: str, websocket_url: str) -> str:
        return f"""<?xml version="1.0" encoding="UTF-8"?>
<Response>
    <Connect>
        <Stream url="{websocket_url}" />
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
            "stream_id": stream_sid,
            "media": {
                "payload": base64.b64encode(audio_bytes).decode("ascii"),
            },
        }
