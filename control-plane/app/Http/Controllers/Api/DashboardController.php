<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Analytics\DashboardAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardAnalyticsService $analyticsService
    ) {
    }

    public function metrics(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id ?? $request->integer('tenant_id', 1);
        $principalId = $request->filled('principal_id') ? $request->integer('principal_id') : null;

        $metrics = $this->analyticsService->getMetrics($tenantId, $principalId);

        return response()->json([
            'tenant_id' => $tenantId,
            'principal_id' => $principalId,
            'data' => $metrics,
        ]);
    }
}
