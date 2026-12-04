<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ForbiddenTopic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ForbiddenTopicController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ForbiddenTopic::query();
        if ($request->filled('principal_id')) {
            $query->where('principal_id', $request->integer('principal_id'));
        }

        return response()->json(['data' => $query->latest('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'topic' => 'required|string|max:255',
            'action' => 'required|in:decline,escalate,end_call',
            'approved_response' => 'required|string|max:1000',
        ]);

        $topic = ForbiddenTopic::create($validated);

        return response()->json([
            'message' => 'Restriction / forbidden topic registered successfully.',
            'data' => $topic,
        ], 201);
    }

    public function destroy(ForbiddenTopic $forbiddenTopic): JsonResponse
    {
        $forbiddenTopic->delete();

        return response()->json(['message' => 'Restriction removed.']);
    }
}
