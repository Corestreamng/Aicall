<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAuditLog;
use App\Services\Compliance\ComplianceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplianceController extends Controller
{
    public function __construct(
        protected ComplianceService $complianceService
    ) {}

    /**
     * Export personal data under NDPA 2023 DSAR.
     */
    public function exportDsar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|integer|exists:tenants,id',
            'phone' => 'required|string',
        ]);

        $export = $this->complianceService->exportDsar(
            tenantId: (int) $validated['tenant_id'],
            phone: $validated['phone'],
            userId: $request->user()?->id,
            ip: $request->ip()
        );

        return response()->json($export);
    }

    /**
     * Delete personal data and anonymize call records under NDPA 2023 Right to Erasure.
     */
    public function deleteDsar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|integer|exists:tenants,id',
            'phone' => 'required|string',
            'reason' => 'nullable|string|max:255',
        ]);

        $result = $this->complianceService->deleteDsar(
            tenantId: (int) $validated['tenant_id'],
            phone: $validated['phone'],
            reason: $validated['reason'] ?? 'ndpa_right_to_erasure',
            userId: $request->user()?->id,
            ip: $request->ip()
        );

        return response()->json($result);
    }

    /**
     * List compliance audit logs for a tenant.
     */
    public function auditLogs(Request $request): JsonResponse
    {
        $tenantId = $request->query('tenant_id');
        $action = $request->query('action');

        $query = ComplianceAuditLog::query();

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        if ($action) {
            $query->where('action', $action);
        }

        $logs = $query->latest('id')->paginate(50);

        return response()->json($logs);
    }
}
