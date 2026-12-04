import time
from typing import Dict, Any, Optional

class CallSession:
    """Stateful call session holding audio buffers, strike counts, and turn tracking."""

    def __init__(
        self,
        call_id: str,
        principal_id: int,
        campaign_id: Optional[int] = None,
        language: str = "en",
        stream_sid: str = "",
        voice_profile: Optional[Dict[str, Any]] = None
    ):
        self.call_id = call_id
        self.principal_id = principal_id
        self.campaign_id = campaign_id
        self.language = language
        self.stream_sid = stream_sid
        self.voice_profile = voice_profile or {}
        self.metadata: Dict[str, Any] = {}
        
        self.turn_number = 1
        self.strikes = 0
        self.is_active = True
        self.is_speaking = False
        self.audio_in_buffer = bytearray()
        self.created_at = time.time()
        self.last_audio_received_at = time.time()

    def append_audio(self, chunk: bytes) -> None:
        self.audio_in_buffer.extend(chunk)
        self.last_audio_received_at = time.time()

    def get_and_clear_audio(self) -> bytes:
        audio = bytes(self.audio_in_buffer)
        self.audio_in_buffer.clear()
        return audio

    def next_turn(self, new_strikes: Optional[int] = None) -> int:
        self.turn_number += 1
        if new_strikes is not None:
            self.strikes = new_strikes
        return self.turn_number

    def terminate(self) -> None:
        self.is_active = False
        self.audio_in_buffer.clear()
