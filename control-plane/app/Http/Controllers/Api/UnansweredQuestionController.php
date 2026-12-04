<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UnansweredQuestion;
use App\Services\Analytics\EscalationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnansweredQuestionController extends Controller
{
    public function __construct(
        protected EscalationService $escalationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id ?? $request->integer('tenant_id', 1);

        $query = UnansweredQuestion::with('principal')
            ->whereHas('principal', fn($p) => $p->where('tenant_id', $tenantId));

        if ($request->filled('principal_id')) {
            $query->where('principal_id', $request->integer('principal_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        } else {
            $query->where('status', 'pending');
        }

        return response()->json($query->orderByDesc('frequency')->paginate(25));
    }

    public function triage(Request $request, UnansweredQuestion $unansweredQuestion): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:addressed,dismissed,pending',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $updated = $this->escalationService->triageUnansweredQuestion(
            $unansweredQuestion,
            $validated['status'],
            $validated['admin_notes'] ?? null
        );

        return response()->json([
            'message' => "Unanswered question #{$unansweredQuestion->id} marked as {$validated['status']}.",
            'data' => $updated,
        ]);
    }
}
