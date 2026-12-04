from fastapi import APIRouter, Request, Response
from app.config import settings
from app.providers.telephony.africas_talking import AfricasTalkingTelephonyProvider
from app.providers.telephony.twilio import TwilioTelephonyProvider
from app.providers.telephony.telnyx import TelnyxTelephonyProvider

router = APIRouter(prefix="/telephony", tags=["Telephony"])

telephony_providers = {
    "africas_talking": AfricasTalkingTelephonyProvider(),
    "twilio": TwilioTelephonyProvider(),
    "telnyx": TelnyxTelephonyProvider(),
}

@router.post("/webhook/{provider}")
async def incoming_call_webhook(provider: str, request: Request):
    """
    Handle inbound or outbound call initiation webhooks from telephony carriers.
    Returns carrier-specific XML/TwiML/TeXML instructing carrier to connect media stream.
    """
    handler = telephony_providers.get(provider.lower())
    if not handler:
        return Response(content="Unsupported provider", status_code=400)

    # Parse headers and form/JSON payload
    headers = dict(request.headers)
    if "application/x-www-form-urlencoded" in headers.get("content-type", ""):
        form_data = await request.form()
        payload = dict(form_data)
    else:
        try:
            payload = await request.json()
        except Exception:
            payload = {}

    call_info = handler.parse_incoming_webhook(headers, payload)
    call_id = call_info["call_id"] or "call_unknown"

    # Construct the streaming WebSocket URL
    host = request.headers.get("host", "localhost:8000")
    protocol = "wss" if request.url.scheme == "https" else "ws"
    ws_url = f"{protocol}://{host}/ws/call/{call_id}?provider={provider}"

    xml_response = handler.generate_streaming_response(call_id, ws_url)
    return Response(content=xml_response, media_type="application/xml")
