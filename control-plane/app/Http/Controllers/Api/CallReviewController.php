<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Services\Analytics\CallReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CallReviewController extends Controller
{
    public function __construct(
        protected CallReviewService $reviewService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id ?? $request->integer('tenant_id', 1);

        $query = Call::with(['principal', 'campaign', 'contact'])
            ->whereHas('principal', fn($p) => $p->where('tenant_id', $tenantId));

        if ($request->filled('principal_id')) {
            $query->where('principal_id', $request->integer('principal_id'));
        }

        if ($request->filled('campaign_id')) {
            $query->where('campaign_id', $request->integer('campaign_id'));
        }

        if ($request->filled('direction')) {
            $query->where('direction', $request->string('direction'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->boolean('flagged_only')) {
            $query->where('flagged', true);
        }

        if ($request->filled('sentiment')) {
            $query->where('sentiment', $request->string('sentiment'));
        }

        return response()->json($query->latest()->paginate(25));
    }

    public function show(Call $call): JsonResponse
    {
        $audit = $this->reviewService->getCallAuditReview($call);
        return response()->json(['data' => $audit]);
    }
}
