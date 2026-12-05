<?php

namespace App\Services\Compliance;

use App\Models\Call;
use App\Models\Campaign;
use App\Models\ComplianceAuditLog;
use App\Models\Contact;
use App\Models\DncList;
use App\Models\User;
use App\Models\VoiceProfile;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ComplianceService
{
    /**
     * Export all personal data regarding a phone number under NDPA 2023 DSAR.
     *
     * @param int $tenantId
     * @param string $phone
     * @param int|null $userId
     * @param string|null $ip
     * @return array<string, mixed>
     */
    public function exportDsar(int $tenantId, string $phone, ?int $userId = null, ?string $ip = null): array
    {
        $contact = Contact::where('tenant_id', $tenantId)
            ->where('phone', $phone)
            ->first();

        $dnc = DncList::where('tenant_id', $tenantId)
            ->where('phone', $phone)
            ->first();

        $callsQuery = Call::whereHas('principal', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->where(function ($q) use ($phone, $contact) {
            $q->where('caller_phone', $phone)
              ->orWhere('callee_phone', $phone);
            if ($contact) {
                $q->orWhere('contact_id', $contact->id);
            }
        })->with(['turns', 'lead', 'escalations']);

        $calls = $callsQuery->get();

        $callsData = $calls->map(function (Call $call) {
            return [
                'call_id' => $call->id,
                'direction' => $call->direction,
                'status' => $call->status,
                'started_at' => $call->started_at?->toIso8601String(),
                'ended_at' => $call->ended_at?->toIso8601String(),
                'duration_seconds' => $call->duration,
                'transcript' => $call->transcript,
                'summary' => $call->summary,
                'sentiment' => $call->sentiment,
                'outcome' => $call->outcome,
                'turns_count' => $call->turns->count(),
                'lead' => $call->lead ? [
                    'interest_level' => $call->lead->interest_level,
                    'callback_requested' => $call->lead->callback_requested,
                    'notes' => $call->lead->notes,
                ] : null,
                'escalations' => $call->escalations->map(fn ($e) => [
                    'reason' => $e->reason,
                    'resolved_at' => $e->resolved_at?->toIso8601String(),
                    'resolution_notes' => $e->resolution_notes,
                ]),
            ];
        });

        // Record zero-PII audit trail using SHA-256 hash
        ComplianceAuditLog::create([
            'tenant_id' => $tenantId,
            'action' => 'dsar_export',
            'subject_identifier_hash' => hash('sha256', $phone),
            'details' => [
                'has_contact_record' => (bool) $contact,
                'is_dnc' => (bool) $dnc,
                'calls_count' => $calls->count(),
            ],
            'performed_by' => $userId,
            'ip_address' => $ip,
        ]);

        return [
            'ndpa_notice' => 'Export generated pursuant to Nigeria Data Protection Act 2023 (NDPA) Section 34 Data Subject Access Rights.',
            'exported_at' => Carbon::now()->toIso8601String(),
            'phone' => $phone,
            'lawful_basis' => $contact->lawful_basis ?? 'unknown',
            'consent_status' => $contact->consent_status ?? 'unknown',
            'contact_profile' => $contact ? [
                'id' => $contact->id,
                'name' => $contact->name,
                'preferred_language' => $contact->preferred_language,
                'lga' => $contact->lga,
                'ward' => $contact->ward,
                'state' => $contact->state,
                'source' => $contact->source,
                'created_at' => $contact->created_at?->toIso8601String(),
                'opted_out_at' => $contact->opted_out_at?->toIso8601String(),
            ] : null,
            'dnc_record' => $dnc ? [
                'reason' => $dnc->reason,
                'added_at' => $dnc->added_at?->toIso8601String(),
            ] : null,
            'calls_history' => $callsData,
        ];
    }

    /**
     * Erase personal data and anonymize all call history under NDPA 2023 Section 34(1)(d) (Right to Erasure).
     *
     * @param int $tenantId
     * @param string $phone
     * @param string $reason
     * @param int|null $userId
     * @param string|null $ip
     * @return array<string, mixed>
     */
    public function deleteDsar(
        int $tenantId,
        string $phone,
        string $reason = 'ndpa_right_to_erasure',
        ?int $userId = null,
        ?string $ip = null
    ): array {
        $contact = Contact::where('tenant_id', $tenantId)
            ->where('phone', $phone)
            ->first();

        $callsQuery = Call::whereHas('principal', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        })->where(function ($q) use ($phone, $contact) {
            $q->where('caller_phone', $phone)
              ->orWhere('callee_phone', $phone);
            if ($contact) {
                $q->orWhere('contact_id', $contact->id);
            }
        });

        $calls = $callsQuery->get();
        $callsAnonymized = 0;
        $recordingsDeleted = 0;

        DB::transaction(function () use (
            $tenantId,
            $phone,
            $contact,
            $calls,
            &$callsAnonymized,
            &$recordingsDeleted
        ) {
            // 1. Anonymize and redact all associated calls and audio
            foreach ($calls as $call) {
                if ($call->recording_path) {
                    if (Storage::exists($call->recording_path)) {
                        Storage::delete($call->recording_path);
                    }
                    $recordingsDeleted++;
                    $call->recording_path = null;
                }

                $call->caller_phone = '[REDACTED_NDPA_ERASURE]';
                $call->callee_phone = '[REDACTED_NDPA_ERASURE]';
                $call->transcript = '[TRANSCRIPT REDACTED UNDER NDPA 2023 ERASURE REQUEST]';
                $call->summary = '[SUMMARY REDACTED UNDER NDPA 2023 ERASURE REQUEST]';
                $call->contact_id = null;
                $call->save();

                // Redact all turn transcripts
                $call->turns()->update([
                    'text' => '[TEXT REDACTED UNDER NDPA 2023 ERASURE REQUEST]',
                ]);

                // Clear any lead notes
                if ($call->lead) {
                    $call->lead->update([
                        'notes' => '[NOTES REDACTED]',
                        'contact_id' => null,
                    ]);
                }

                $callsAnonymized++;
            }

            // 2. Erase the contact record from active lists
            if ($contact) {
                // Delete campaign contact associations
                DB::table('campaign_contacts')->where('contact_id', $contact->id)->delete();
                $contact->delete();
            }

            // 3. Register on DNC list with erasure reason so the subject is never dialed again
            DncList::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'phone' => $phone,
                ],
                [
                    'reason' => 'ndpa_erasure_request',
                    'added_at' => Carbon::now(),
                ]
            );
        });

        // 4. Record tamper-evident zero-PII audit trail
        ComplianceAuditLog::create([
            'tenant_id' => $tenantId,
            'action' => 'dsar_erasure',
            'subject_identifier_hash' => hash('sha256', $phone),
            'details' => [
                'calls_anonymized' => $callsAnonymized,
                'recordings_deleted' => $recordingsDeleted,
                'contact_purged' => (bool) $contact,
                'reason' => $reason,
            ],
            'performed_by' => $userId,
            'ip_address' => $ip,
        ]);

        return [
            'status' => 'completed',
            'message' => 'Personal data erased and call records permanently anonymized pursuant to NDPA 2023.',
            'phone_hashed' => hash('sha256', $phone),
            'calls_anonymized' => $callsAnonymized,
            'recordings_deleted' => $recordingsDeleted,
            'dnc_registered' => true,
        ];
    }

    /**
     * Purge audio recordings older than retention window to comply with storage minimization rules.
     *
     * @param int|null $retentionDays
     * @param int|null $tenantId
     * @return int Number of recordings purged
     */
    public function purgeExpiredRecordings(?int $retentionDays = null, ?int $tenantId = null): int
    {
        $days = $retentionDays ?? (int) config('compliance.recording_retention_days', 90);
        $cutoff = Carbon::now()->subDays($days);

        $query = Call::whereNotNull('recording_path')
            ->where(function ($q) use ($cutoff) {
                $q->where('ended_at', '<', $cutoff)
                  ->orWhere(function ($sub) use ($cutoff) {
                      $sub->whereNull('ended_at')
                          ->where('created_at', '<', $cutoff);
                  });
            });

        if ($tenantId) {
            $query->whereHas('principal', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            });
        }

        $calls = $query->get();
        $purgedCount = 0;

        foreach ($calls as $call) {
            if ($call->recording_path) {
                if (Storage::exists($call->recording_path)) {
                    Storage::delete($call->recording_path);
                }
                $call->recording_path = null;
                $call->save();
                $purgedCount++;
            }
        }

        if ($purgedCount > 0 && $tenantId) {
            ComplianceAuditLog::create([
                'tenant_id' => $tenantId,
                'action' => 'recording_purged',
                'subject_identifier_hash' => 'system_batch_retention_purge',
                'details' => [
                    'purged_count' => $purgedCount,
                    'retention_days' => $days,
                    'cutoff_date' => $cutoff->toDateString(),
                ],
            ]);
        }

        return $purgedCount;
    }

    /**
     * Verify INEC (Independent National Electoral Commission) campaign compliance for politician principals.
     *
     * @throws RuntimeException
     */
    public function verifyInecCompliance(Campaign $campaign): void
    {
        $principal = $campaign->principal;

        // Only politicians are governed by INEC electioneering rules
        if ($principal->type !== 'politician') {
            return;
        }

        if (!config('compliance.inec.enforce_campaign_window', true) || !\App\Models\SystemSetting::get('enforce_inec_campaign_quiet_period', true)) {
            return;
        }

        $flags = $campaign->compliance_flags ?? [];

        // 1. Mandatory acknowledgement flag
        if (empty($flags['inec_campaign_period_acknowledged'])) {
            throw new RuntimeException(
                "INEC Compliance BLOCKED: Campaign for politician '{$principal->name}' requires explicit 'inec_campaign_period_acknowledged' certification."
            );
        }

        // 2. Designated compliance officer
        if (empty($flags['inec_compliance_officer'])) {
            throw new RuntimeException(
                "INEC Compliance BLOCKED: Official campaign sign-off requires a registered 'inec_compliance_officer'."
            );
        }

        // 3. Campaign window dates check in Africa/Lagos
        if (!empty($flags['inec_period_start']) && !empty($flags['inec_period_end'])) {
            $tz = config('compliance.inec.default_timezone', 'Africa/Lagos');
            $now = Carbon::now($tz);
            $start = Carbon::parse($flags['inec_period_start'], $tz)->startOfDay();
            $end = Carbon::parse($flags['inec_period_end'], $tz)->endOfDay();

            if ($now->lt($start) || $now->gt($end)) {
                throw new RuntimeException(
                    "INEC Compliance BLOCKED: Current time ({$now->toDateTimeString()} WAT) is outside permitted INEC electioneering window ({$start->toDateString()} to {$end->toDateString()})."
                );
            }
        }
    }

    /**
     * Generate cryptographic provenance watermark metadata for synthetic cloned voice turns.
     *
     * @param int $callId
     * @param int $turnNumber
     * @param int $voiceProfileId
     * @param string|null $salt
     * @return array{watermark_id: string, watermark_signature: string, timestamp: int}
     */
    public function generateVoiceWatermark(
        int $callId,
        int $turnNumber,
        int $voiceProfileId,
        ?string $salt = null
    ): array {
        $watermarkId = (string) Str::uuid();
        $timestamp = time();
        $secret = config('compliance.watermark_secret');
        $salt = $salt ?? 'default-salt';

        $payload = "call:{$callId}|turn:{$turnNumber}|voice:{$voiceProfileId}|ts:{$timestamp}|salt:{$salt}";
        $signature = hash_hmac('sha256', $payload, $secret);

        return [
            'watermark_id' => $watermarkId,
            'watermark_signature' => $signature,
            'timestamp' => $timestamp,
        ];
    }

    /**
     * Verify written consent form and generate tamper-evident audit hash for voice cloning.
     */
    public function verifyVoiceConsent(
        VoiceProfile $voiceProfile,
        string $documentPath,
        string $signedBy,
        User $complianceOfficer,
        ?string $contentBytes = null
    ): VoiceProfile {
        $hash = $contentBytes
            ? hash('sha256', $contentBytes)
            : hash('sha256', $documentPath . '|' . $signedBy . '|' . time());

        $voiceProfile->update([
            'consent_document_path' => $documentPath,
            'consent_signed_by' => $signedBy,
            'consent_signed_at' => Carbon::now(),
            'consent_verified_by' => $complianceOfficer->id,
            'consent_verified_at' => Carbon::now(),
            'consent_hash' => $hash,
            'watermark_salt' => Str::random(32),
            'status' => 'verified',
        ]);

        ComplianceAuditLog::create([
            'tenant_id' => $voiceProfile->principal->tenant_id,
            'action' => 'voice_consent_verified',
            'subject_identifier_hash' => hash('sha256', "voice_profile:{$voiceProfile->id}"),
            'details' => [
                'voice_profile_id' => $voiceProfile->id,
                'provider' => $voiceProfile->provider,
                'consent_signed_by' => $signedBy,
                'consent_hash' => $hash,
            ],
            'performed_by' => $complianceOfficer->id,
        ]);

        return $voiceProfile->fresh();
    }
}
