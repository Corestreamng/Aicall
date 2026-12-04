<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeSource;
use App\Services\Knowledge\KnowledgeIngestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KnowledgeSourceController extends Controller
{
    public function __construct(
        protected KnowledgeIngestionService $ingestionService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = KnowledgeSource::with('approver');

        if ($request->filled('principal_id')) {
            $query->where('principal_id', $request->integer('principal_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'type' => 'required|in:document,url,manual_faq,fact',
            'title' => 'required|string|max:255',
            'raw_content' => 'required|string',
            'file_path' => 'nullable|string',
            'process_now' => 'nullable|boolean',
        ]);

        $source = $this->ingestionService->createSource($validated, $request->user());

        return response()->json([
            'message' => 'Knowledge source created in draft status.',
            'data' => $source->load('chunks'),
        ], 201);
    }

    public function show(KnowledgeSource $knowledgeSource): JsonResponse
    {
        return response()->json([
            'data' => $knowledgeSource->load(['chunks', 'facts', 'approver']),
        ]);
    }

    public function update(Request $request, KnowledgeSource $knowledgeSource): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:document,url,manual_faq,fact',
            'raw_content' => 'sometimes|required|string',
            'file_path' => 'nullable|string',
            'process_now' => 'nullable|boolean',
        ]);

        $updated = $this->ingestionService->updateSource($knowledgeSource, $validated, $request->user());

        return response()->json([
            'message' => 'Knowledge source updated. Note: Content edits reset status to draft and increment version.',
            'data' => $updated,
        ]);
    }

    public function approve(Request $request, KnowledgeSource $knowledgeSource): JsonResponse
    {
        $approver = $request->user() ?? \App\Models\User::first();
        if (!$approver) {
            return response()->json(['error' => 'An authorized user is required to approve knowledge.'], 401);
        }

        $approved = $this->ingestionService->approveSource($knowledgeSource, $approver);

        return response()->json([
            'message' => 'Knowledge source approved and ready for live call grounding.',
            'data' => $approved,
        ]);
    }

    public function archive(KnowledgeSource $knowledgeSource): JsonResponse
    {
        $archived = $this->ingestionService->archiveSource($knowledgeSource);

        return response()->json([
            'message' => 'Knowledge source archived and removed from live call grounding.',
            'data' => $archived,
        ]);
    }
}
