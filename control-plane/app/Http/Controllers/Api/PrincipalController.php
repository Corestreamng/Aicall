<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Principal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrincipalController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_id' => 'nullable|exists:tenants,id',
            'name' => 'required|string|max:255',
            'type' => 'required|in:politician,business',
            'title_role' => 'required|string|max:255',
            'summary' => 'required|string|max:1000',
            'tone_style' => 'nullable|string|max:255',
            'languages_enabled' => 'nullable|array',
        ]);

        $principal = Principal::create([
            'tenant_id' => $validated['tenant_id'] ?? 1,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'title_role' => $validated['title_role'],
            'summary' => $validated['summary'],
            'tone_style' => $validated['tone_style'] ?? 'Warm, authoritative, clear, and polite',
            'languages_enabled' => $validated['languages_enabled'] ?? ['en'],
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Principal profile registered successfully.',
            'data' => $principal,
        ], 201);
    }
}
