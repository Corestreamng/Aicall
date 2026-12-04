<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\DncList;
use App\Services\Campaign\ContactImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DncController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id ?? $request->integer('tenant_id', 1);
        $dnc = DncList::where('tenant_id', $tenantId)->latest('added_at')->paginate(50);
        return response()->json($dnc);
    }

    public function store(Request $request, ContactImportService $importService): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'phone' => 'required|string',
            'reason' => 'nullable|string',
        ]);

        $normalized = $importService->normalizePhone($validated['phone']);
        if (!$normalized) {
            return response()->json(['error' => 'Invalid phone number format.'], 422);
        }

        $dnc = DncList::firstOrCreate(
            ['tenant_id' => $validated['tenant_id'], 'phone' => $normalized],
            ['reason' => $validated['reason'] ?? 'admin_manual_addition', 'added_at' => now()]
        );

        // Update any matching contact
        Contact::where('tenant_id', $validated['tenant_id'])
            ->where('phone', $normalized)
            ->update([
                'consent_status' => 'revoked',
                'opted_out_at' => now(),
            ]);

        return response()->json([
            'message' => "Phone number {$normalized} added to Do-Not-Call list.",
            'data' => $dnc,
        ], 201);
    }

    public function destroy(DncList $dnc): JsonResponse
    {
        $dnc->delete();
        return response()->json(['message' => 'Removed from Do-Not-Call list.']);
    }
}
