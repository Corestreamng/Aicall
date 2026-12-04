<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Escalation;
use App\Models\User;
use App\Services\Analytics\EscalationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EscalationController extends Controller
{
    public function __construct(
        protected EscalationService $escalationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id ?? $request->integer('tenant_id', 1);

        $query = Escalation::with(['call.principal', 'call.contact', 'assignee'])
            ->whereHas('call.principal', fn($p) => $p->where('tenant_id', $tenantId));

        if ($request->boolean('unresolved_only', true)) {
            $query->whereNull('resolved_at');
        }

        return response()->json($query->latest()->paginate(25));
    }

    public function assign(Request $request, Escalation $escalation): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['user_id']);
        $updated = $this->escalationService->assign($escalation, $user);

        return response()->json([
            'message' => "Escalation #{$escalation->id} assigned to {$user->name}.",
            'data' => $updated->load('assignee'),
        ]);
    }

    public function resolve(Request $request, Escalation $escalation): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'required|string|max:1000',
        ]);

        $resolved = $this->escalationService->resolve($escalation, $validated['notes'], $request->user());

        return response()->json([
            'message' => "Escalation #{$escalation->id} resolved.",
            'data' => $resolved,
        ]);
    }
}
