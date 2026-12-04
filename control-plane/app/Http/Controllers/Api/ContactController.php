<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Tenant;
use App\Services\Campaign\ContactImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function __construct(
        protected ContactImportService $importService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()?->tenant_id ?? $request->integer('tenant_id', 1);
        $query = Contact::where('tenant_id', $tenantId);

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('consent_status')) {
            $query->where('consent_status', $request->string('consent_status'));
        }

        if ($request->filled('tag')) {
            $tag = trim((string) $request->string('tag'));
            $query->whereJsonContains('tags', $tag);
        }

        return response()->json($query->latest()->paginate(50));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'phone' => 'required|string',
            'name' => 'nullable|string|max:255',
            'preferred_language' => 'nullable|string|max:10',
            'lga' => 'nullable|string|max:100',
            'ward' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'tags' => 'nullable',
            'lawful_basis' => 'nullable|string',
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $result = $this->importService->import($tenant, [$validated]);

        if ($result['dnc_filtered'] > 0) {
            return response()->json([
                'error' => 'Contact creation rejected: phone number is registered on the Do-Not-Call (DNC) list.',
            ], 422);
        }

        $contact = $result['contacts'][0] ?? null;

        return response()->json([
            'message' => 'Contact saved successfully.',
            'data' => $contact,
        ], 201);
    }

    public function importCsv(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'required|exists:tenants,id',
            'csv_content' => 'required_without:csv_file|string',
            'csv_file' => 'nullable|file|mimes:csv,txt',
            'lawful_basis' => 'nullable|string',
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);

        if ($request->hasFile('csv_file')) {
            $content = file_get_contents($request->file('csv_file')->getRealPath());
        } else {
            $content = $validated['csv_content'];
        }

        $report = $this->importService->import(
            tenant: $tenant,
            csvData: $content,
            lawfulBasis: $validated['lawful_basis'] ?? 'consent'
        );

        return response()->json([
            'message' => "CSV processed. Imported {$report['imported']} new, updated {$report['updated']}, filtered {$report['dnc_filtered']} on DNC.",
            'report' => [
                'total_rows' => $report['total_rows'],
                'imported' => $report['imported'],
                'updated' => $report['updated'],
                'dnc_filtered' => $report['dnc_filtered'],
                'invalid_phone' => $report['invalid_phone'],
            ],
        ]);
    }

    public function optOut(Request $request, Contact $contact): JsonResponse
    {
        $contact->optOut($request->string('reason', 'manual_opt_out'));

        return response()->json([
            'message' => "Contact {$contact->phone} opted out and added to Do-Not-Call registry.",
            'data' => $contact->fresh(),
        ]);
    }
}
