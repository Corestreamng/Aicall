<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAuditLog;
use App\Models\Principal;
use App\Models\VoiceProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Registers a consented ElevenLabs voice for a principal.
 * Requires the signed written consent document (uploaded) and an officer attestation.
 */
class VoiceProfileController extends Controller
{
    public function store(Request $request, Principal $principal): JsonResponse
    {
        $validated = $request->validate([
            'provider_voice_id' => 'required|string|max:120',
            'consent_signed_by' => 'required|string|max:255',
            'consent_signed_at' => 'required|date|before_or_equal:today',
            'consent_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'attest' => 'accepted',
        ]);

        $file = $request->file('consent_document');
        $hash = hash_file('sha256', $file->getRealPath());
        $path = $file->storeAs('consent', "principal-{$principal->id}-" . now()->format('YmdHis') . '.' . $file->getClientOriginalExtension(), 'local');

        $profile = VoiceProfile::create([
            'principal_id' => $principal->id,
            'provider' => 'elevenlabs',
            'provider_voice_id' => trim($validated['provider_voice_id']),
            'sample_files' => [],
            'consent_document_path' => $path,
            'consent_signed_by' => $validated['consent_signed_by'],
            'consent_signed_at' => $validated['consent_signed_at'],
            'consent_verified_by' => $request->user()->id,
            'consent_verified_at' => now(),
            'consent_hash' => $hash,
            'watermark_salt' => Str::random(32),
            'status' => 'cloned',
            'audit_metadata' => [
                'registered_ip' => $request->ip(),
                'registered_by' => $request->user()->email,
            ],
        ]);

        ComplianceAuditLog::create([
            'tenant_id' => $principal->tenant_id,
            'action' => 'voice_consent_verified',
            'subject_identifier_hash' => $hash,
            'details' => ['principal_id' => $principal->id, 'voice_profile_id' => $profile->id],
            'performed_by' => $request->user()->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'Consented voice registered and verified.',
            'data' => $profile,
        ], 201);
    }

    public function revoke(Request $request, VoiceProfile $voiceProfile): JsonResponse
    {
        $voiceProfile->revokeConsent('revoked_by_' . ($request->user()?->email ?? 'operator'));

        return response()->json(['message' => 'Voice consent revoked. Running campaigns for this principal were paused.']);
    }
}
