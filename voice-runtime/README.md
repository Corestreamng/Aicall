# AI Voice Agent Platform - Voice Runtime (FastAPI)

Real-time, sub-second latency voice execution service communicating with telephony carriers over WebSocket and grounded by the Laravel control plane.

---

## Phase 5 Deliverables Summary

1. **Streaming Audio Call Loop (`LiveCallPipeline`)**:
   - Bi-directional audio loop handling speech recognition, Laravel grounding & safety verification, and streaming TTS in the Principal's voice.
   - Designed for sub-second latency to first audio chunk.

2. **Telephony Carrier Abstraction Layer**:
   - `AfricasTalkingTelephonyProvider`: Africa's Talking Voice XML media streaming and signaling.
   - `TwilioTelephonyProvider`: Twilio Voice TwiML `<Connect><Stream>` bi-directional audio bridge.
   - `TelnyxTelephonyProvider`: Telnyx Call Control / TeXML streaming adapter.

3. **Speech-to-Text (STT) Abstraction Layer**:
   - `DeepgramSttProvider`: Low-latency real-time streaming speech-to-text.
   - `WhisperSttProvider`: OpenAI Whisper batch/stream adapter.
   - `GoogleSttProvider`: Google Cloud Speech-to-Text adapter.

4. **Consented Voice Cloning & TTS Abstraction Layer**:
   - `ElevenLabsTtsProvider`: Consented voice cloning and streaming synthesis.
   - `CartesiaTtsProvider`: Cartesia Sonic ultra-low-latency voice streaming.
   - `PlayHtTtsProvider`: PlayHT voice adapter.
   - **Non-Negotiable Consent Barrier (`validate_consent()`)**:
     Voice cloning is **strictly rejected** unless the consent record contains:
     `consent_document_path`, `consent_signed_by`, `consent_signed_at`, `consent_verified_by`, `consent_verified_at`, and `status == 'verified'`.
     Revoked consent immediately blocks synthesis.

5. **Orchestrator Adapter (MVP switch)**:
   - Config-driven adapter for `LiveKit Agents`, `Vapi`, and `Retell`.

6. **Signed Control-Plane Bridge (`LaravelClient`)**:
   - Authenticates with Laravel control-plane via HMAC-SHA256 signatures (`X-Voice-Signature` and `X-Voice-Timestamp`).

---

## How to Run & Test

```bash
cd voice-runtime

# Activate virtual environment
source .venv/bin/activate

# Run test suite
pytest

# Start the live FastAPI server
uvicorn app.main:app --host 0.0.0.0 --port 8000 --reload
```
