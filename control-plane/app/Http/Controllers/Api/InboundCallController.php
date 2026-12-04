<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Services\Campaign\InboundCallService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InboundCallController extends Controller
{
    public function __construct(
        protected InboundCallService $inboundService
    ) {
    }

    /**
     * Inbound call initiation webhook (called by voice runtime or telephony gateway).
     */
    public function initiate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'caller_phone' => 'required|string',
            'destination_phone' => 'required|string',
            'provider' => 'nullable|string',
            'session_id' => 'nullable|string',
        ]);

        $result = $this->inboundService->handleIncomingCall(
            callerPhone: $validated['caller_phone'],
            destinationPhone: $validated['destination_phone'],
            provider: $validated['provider'] ?? 'africas_talking',
            providerSessionId: $validated['session_id'] ?? null
        );

        return response()->json([
            'call_id' => $result['call']->id,
            'principal_id' => $result['call']->principal_id,
            'campaign_id' => $result['call']->campaign_id,
            'greeting' => $result['greeting'],
            'status' => $result['call']->status,
        ], 201);
    }

    /**
     * Process conversational turn for an active inbound call.
     */
    public function turn(Request $request, Call $call): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'turn_number' => 'nullable|integer|min:1',
        ]);

        $result = $this->inboundService->processInboundTurn(
            call: $call,
            callerMessage: $validated['message'],
            turnNumber: (int) ($validated['turn_number'] ?? 1)
        );

        return response()->json($result);
    }
}
