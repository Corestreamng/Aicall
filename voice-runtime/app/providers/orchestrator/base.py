from abc import ABC, abstractmethod
from typing import Dict, Any

class OrchestratorAdapter(ABC):
    """Optional Orchestrator Adapter interface for running live call loops via LiveKit / Vapi / Retell."""

    @abstractmethod
    def get_name(self) -> str:
        pass

    @abstractmethod
    async def dispatch_call(self, call_payload: Dict[str, Any]) -> Dict[str, Any]:
        """Dispatch call to external orchestrator."""
        pass

    @abstractmethod
    async def handle_orchestrator_webhook(self, event_data: Dict[str, Any]) -> Dict[str, Any]:
        """Translate orchestrator webhooks back to standard platform call events."""
        pass


class LiveKitOrchestratorAdapter(OrchestratorAdapter):
    def __init__(self, api_key: str = "", api_secret: str = "", ws_url: str = ""):
        self.api_key = api_key
        self.api_secret = api_secret
        self.ws_url = ws_url

    def get_name(self) -> str:
        return "livekit"

    async def dispatch_call(self, call_payload: Dict[str, Any]) -> Dict[str, Any]:
        return {
            "status": "dispatched",
            "orchestrator": "livekit",
            "room_name": f"call_room_{call_payload.get('call_id')}",
            "token": "simulated_livekit_participant_token",
        }

    async def handle_orchestrator_webhook(self, event_data: Dict[str, Any]) -> Dict[str, Any]:
        return {
            "event": event_data.get("event", "participant_joined"),
            "call_id": event_data.get("room", {}).get("name", "").replace("call_room_", ""),
        }


class VapiOrchestratorAdapter(OrchestratorAdapter):
    def __init__(self, api_key: str = ""):
        self.api_key = api_key

    def get_name(self) -> str:
        return "vapi"

    async def dispatch_call(self, call_payload: Dict[str, Any]) -> Dict[str, Any]:
        return {
            "status": "dispatched",
            "orchestrator": "vapi",
            "vapi_call_id": f"vapi_{call_payload.get('call_id')}",
        }

    async def handle_orchestrator_webhook(self, event_data: Dict[str, Any]) -> Dict[str, Any]:
        return {
            "event": event_data.get("message", {}).get("type", "status-update"),
            "call_id": event_data.get("message", {}).get("call", {}).get("id", ""),
        }


class RetellOrchestratorAdapter(OrchestratorAdapter):
    def __init__(self, api_key: str = ""):
        self.api_key = api_key

    def get_name(self) -> str:
        return "retell"

    async def dispatch_call(self, call_payload: Dict[str, Any]) -> Dict[str, Any]:
        return {
            "status": "dispatched",
            "orchestrator": "retell",
            "retell_call_id": f"retell_{call_payload.get('call_id')}",
        }

    async def handle_orchestrator_webhook(self, event_data: Dict[str, Any]) -> Dict[str, Any]:
        return {
            "event": event_data.get("event", "call_started"),
            "call_id": event_data.get("call_id", ""),
        }
