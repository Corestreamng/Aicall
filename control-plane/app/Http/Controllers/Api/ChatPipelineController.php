<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Campaign;
use App\Models\Principal;
use App\Services\Chat\ChatPipeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatPipelineController extends Controller
{
    public function __construct(
        protected ChatPipeline $chatPipeline
    ) {
    }

    /**
     * Real-time text chat turn endpoint (used by voice runtime WebSocket loop and simulator).
     */
    public function turn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'message' => 'required|string|max:1000',
            'campaign_id' => 'nullable|exists:campaigns,id',
            'call_id' => 'nullable|exists:calls,id',
            'turn_number' => 'nullable|integer|min:1',
            'strikes' => 'nullable|integer|min:0',
            'language' => 'nullable|string|max:10',
        ]);

        $principal = Principal::with('forbiddenTopics')->findOrFail($validated['principal_id']);
        $campaign = !empty($validated['campaign_id'])
            ? Campaign::find($validated['campaign_id'])
            : ($principal->campaigns()->where('status', 'running')->latest('id')->first()
                ?? $principal->campaigns()->latest('id')->first());
        $call = !empty($validated['call_id']) ? Call::with('contact')->find($validated['call_id']) : null;

        $result = $this->chatPipeline->processTurn(
            principal: $principal,
            callerText: $validated['message'],
            campaign: $campaign,
            call: $call,
            contact: $call?->contact,
            turnNumber: (int) ($validated['turn_number'] ?? 1),
            strikes: (int) ($validated['strikes'] ?? 0),
            language: $validated['language'] ?? 'en'
        );

        return response()->json($result);
    }
}
