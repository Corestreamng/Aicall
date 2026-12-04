<?php

namespace App\Http\Controllers\Api;

use App\Events\Call\CallTakeoverEvent;
use App\Http\Controllers\Controller;
use App\Models\Call;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveMonitorController extends Controller
{
    /**
     * Get real-time active calls currently in progress.
     */
    public function activeCalls(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id ?? $request->integer('tenant_id', 1);

        $calls = Call::with(['principal', 'campaign', 'contact'])
            ->whereHas('principal', fn($p) => $p->where('tenant_id', $tenantId))
            ->whereIn('status', ['ringing', 'in_progress'])
            ->latest('started_at')
            ->get();

        return response()->json([
            'count' => $calls->count(),
            'data' => $calls,
        ]);
    }

    /**
     * Human operator supervisor takeover of a live call.
     */
    public function takeover(Request $request, Call $call): JsonResponse
    {
        $operator = $request->user() ?? \App\Models\User::first();
        if (!$operator) {
            return response()->json(['error' => 'Authenticated operator required for call takeover.'], 401);
        }

        // Broadcast live takeover event
        event(new CallTakeoverEvent($call, $operator));

        $call->update([
            'outcome' => 'supervisor_takeover',
            'summary' => "Human operator {$operator->name} took over the call from the AI assistant.",
        ]);

        return response()->json([
            'message' => "Call #{$call->id} successfully taken over by operator {$operator->name}.",
            'call' => $call->fresh(),
        ]);
    }
}
