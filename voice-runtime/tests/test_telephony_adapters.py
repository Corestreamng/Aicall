import base64
from app.providers.telephony.africas_talking import AfricasTalkingTelephonyProvider
from app.providers.telephony.twilio import TwilioTelephonyProvider
from app.providers.telephony.telnyx import TelnyxTelephonyProvider

def test_africas_talking_adapter():
    provider = AfricasTalkingTelephonyProvider()
    payload = {
        "sessionId": "at_sess_123",
        "callerNumber": "+2348011112222",
        "destinationNumber": "+2348099998888",
        "direction": "inbound",
    }
    parsed = provider.parse_incoming_webhook({}, payload)
    assert parsed["call_id"] == "at_sess_123"
    assert parsed["caller_phone"] == "+2348011112222"
    assert parsed["direction"] == "inbound"

    xml = provider.generate_streaming_response("at_sess_123", "wss://example.com/stream")
    assert "<MediaStream" in xml
    assert "wss://example.com/stream" in xml

    # Media framing
    raw_audio = b"\x01\x02\x03\x04"
    encoded = provider.encode_media_message(raw_audio, "at_sess_123")
    assert encoded["event"] == "media"
    decoded = provider.decode_media_message(encoded)
    assert decoded == raw_audio

def test_twilio_adapter():
    provider = TwilioTelephonyProvider()
    payload = {
        "CallSid": "CA123456789",
        "From": "+2348012345678",
        "To": "+2348098765432",
        "Direction": "inbound",
    }
    parsed = provider.parse_incoming_webhook({}, payload)
    assert parsed["call_id"] == "CA123456789"
    assert parsed["caller_phone"] == "+2348012345678"

    xml = provider.generate_streaming_response("CA123456789", "wss://example.com/twilio")
    assert "<Connect>" in xml
    assert "<Stream" in xml

    raw_audio = b"\x10\x20\x30\x40"
    encoded = provider.encode_media_message(raw_audio, "stream_sid_99")
    decoded = provider.decode_media_message(encoded)
    assert decoded == raw_audio

def test_telnyx_adapter():
    provider = TelnyxTelephonyProvider()
    payload = {
        "data": {
            "payload": {
                "call_control_id": "telnyx_leg_999",
                "from": "+2348000000000",
                "to": "+2348011111111",
                "direction": "incoming",
            }
        }
    }
    parsed = provider.parse_incoming_webhook({}, payload)
    assert parsed["call_id"] == "telnyx_leg_999"
    assert parsed["direction"] == "inbound"
