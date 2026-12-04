from abc import ABC, abstractmethod
from typing import Dict, Any, Optional

class TelephonyProvider(ABC):
    """Abstract Telephony Provider Interface for voice carrier streaming and signaling."""

    @abstractmethod
    def get_provider_name(self) -> str:
        """Return provider identifier (e.g. africas_talking, twilio, telnyx)."""
        pass

    @abstractmethod
    def parse_incoming_webhook(self, headers: Dict[str, str], payload: Dict[str, Any]) -> Dict[str, Any]:
        """
        Normalize incoming call webhook payload to standard format:
        {
            'call_id': str,
            'caller_phone': str,
            'callee_phone': str,
            'direction': 'inbound' | 'outbound',
            'provider_session_id': str
        }
        """
        pass

    @abstractmethod
    def generate_streaming_response(self, call_id: str, websocket_url: str) -> str:
        """Generate XML / TwiML / TeXML / JSON to connect telephony provider to our WebSocket stream."""
        pass

    @abstractmethod
    def decode_media_message(self, message: Dict[str, Any]) -> Optional[bytes]:
        """Extract raw audio PCM bytes from provider's WebSocket media frame."""
        pass

    @abstractmethod
    def encode_media_message(self, audio_bytes: bytes, stream_sid: str) -> Dict[str, Any]:
        """Format raw audio PCM bytes into provider's WebSocket media frame."""
        pass
