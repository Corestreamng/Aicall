<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Knowledge\RetrievalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RetrievalController extends Controller
{
    public function __construct(
        protected RetrievalService $retrievalService
    ) {
    }

    /**
     * Endpoint invoked by call runtime / chat pipeline to fetch approved context.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'query' => 'required|string|max:1000',
            'language' => 'nullable|string|max:10',
            'limit' => 'nullable|integer|min:1|max:10',
        ]);

        $result = $this->retrievalService->search(
            principalId: (int) $validated['principal_id'],
            query: $validated['query'],
            language: $validated['language'] ?? 'en',
            limit: (int) ($validated['limit'] ?? 4)
        );

        return response()->json([
            'principal_id' => (int) $validated['principal_id'],
            'query' => $validated['query'],
            'has_results' => $result->hasResults(),
            'passages' => $result->passages,
            'facts' => $result->facts,
            'used_source_ids' => $result->getUsedSourceIds(),
            'context_string' => $result->toContextString(),
        ]);
    }
}
