<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fact;
use App\Services\Knowledge\FactManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FactController extends Controller
{
    public function __construct(
        protected FactManagementService $factService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Fact::with(['source', 'verifier']);

        if ($request->filled('principal_id')) {
            $query->where('principal_id', $request->integer('principal_id'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->boolean('verified_only')) {
            $query->whereNotNull('verified_at');
        }

        return response()->json($query->latest()->paginate(50));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'key' => 'required|string|max:100',
            'value' => 'required|string',
            'category' => 'required|in:biography,manifesto,achievement,price,service,address,date',
            'source_id' => 'nullable|exists:knowledge_sources,id',
            'verify_immediately' => 'nullable|boolean',
        ]);

        if ($request->boolean('verify_immediately') && $request->user()) {
            $validated['verified_by'] = $request->user()->id;
        }

        $fact = $this->factService->createFact($validated);

        return response()->json([
            'message' => 'Fact created successfully.',
            'data' => $fact,
        ], 201);
    }

    public function verify(Request $request, Fact $fact): JsonResponse
    {
        $verifier = $request->user() ?? \App\Models\User::first();
        if (!$verifier) {
            return response()->json(['error' => 'An authorized user is required to verify facts.'], 401);
        }

        $verified = $this->factService->verifyFact($fact, $verifier);

        return response()->json([
            'message' => 'Fact verified and marked approved for live retrieval.',
            'data' => $verified,
        ]);
    }

    public function destroy(Fact $fact): JsonResponse
    {
        $fact->delete();

        return response()->json(['message' => 'Fact deleted successfully.']);
    }
}
