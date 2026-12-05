<?php

namespace App\Services\Campaign;

use App\Jobs\DispatchCampaignCallsJob;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\DncList;
use App\Services\Compliance\ComplianceService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class CampaignManagerService
{
    /**
     * Create a new campaign with calling window and compliance checklist.
     *
     * @param array<string, mixed> $data
     * @return Campaign
     */
    public function createCampaign(array $data): Campaign
    {
        return Campaign::create([
            'principal_id' => $data['principal_id'],
            'name' => $data['name'],
            'objective' => $data['objective'],
            'language' => $data['language'] ?? 'en',
            'fallback_language' => $data['fallback_language'] ?? null,
            'script_opening' => $data['script_opening'],
            'call_to_action' => $data['call_to_action'],
            'calling_window' => $data['calling_window'] ?? [
                'timezone' => 'Africa/Lagos',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'days' => [1, 2, 3, 4, 5, 6],
            ],
            'max_concurrency' => $data['max_concurrency'] ?? 5,
            'retry_policy' => $data['retry_policy'] ?? [
                'max_attempts' => 3,
                'retry_interval_minutes' => 120,
            ],
            'direction' => $data['direction'] ?? 'outbound',
            'inbound_phone_number' => $data['inbound_phone_number'] ?? null,
            'compliance_flags' => $data['compliance_flags'] ?? [
                'ndpa_basis' => 'consent',
                'ai_disclosure_confirmed' => true,
                'opt_out_confirmed' => true,
                'inec_campaign_period_acknowledged' => true,
            ],
            'audience_summary' => $data['audience_summary'] ?? null,
            'knowledge_source_ids' => $data['knowledge_source_ids'] ?? null,
            'custom_knowledge_text' => $data['custom_knowledge_text'] ?? null,
            'restrictions' => $data['restrictions'] ?? null,
            'retained_for_training' => $data['retained_for_training'] ?? true,
            'training_notes' => $data['training_notes'] ?? null,
            'status' => 'draft',
        ]);
    }

    /**
     * Attach a list of contact IDs to a campaign, filtering out any DNC or opted-out numbers.
     *
     * @param Campaign $campaign
     * @param array<int> $contactIds
     * @return array{attached: int, dnc_skipped: int}
     */
    public function attachContacts(Campaign $campaign, array $contactIds): array
    {
        $tenantId = $campaign->principal->tenant_id;
        $contacts = Contact::where('tenant_id', $tenantId)
            ->whereIn('id', $contactIds)
            ->get();

        $blockedPhones = DncList::where('tenant_id', $tenantId)
            ->pluck('phone')
            ->flip()
            ->all();

        $attached = 0;
        $dncSkipped = 0;

        DB::transaction(function () use ($campaign, $contacts, $blockedPhones, &$attached, &$dncSkipped) {
            foreach ($contacts as $contact) {
                if (isset($blockedPhones[$contact->phone]) || $contact->consent_status === 'revoked') {
                    $dncSkipped++;
                    continue;
                }

                CampaignContact::firstOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'contact_id' => $contact->id,
                    ],
                    [
                        'status' => 'pending',
                        'attempts' => 0,
                    ]
                );
                $attached++;
            }
        });

        return ['attached' => $attached, 'dnc_skipped' => $dncSkipped];
    }

    /**
     * Verify all strict release gates, voice consent, and compliance conditions before activation.
     */
    public function validateActivation(Campaign $campaign): void
    {
        $principal = $campaign->principal;

        // 0. Live provider readiness (no simulated dialing)
        if (in_array($campaign->direction, ['outbound', 'both'], true) && !\App\Support\Integrations::africasTalkingReady()) {
            throw new RuntimeException(
                "Activation BLOCKED: Africa's Talking is not configured. Add your username, API key and phone number in System Settings > Telephony."
            );
        }
        if (!\App\Support\Integrations::llmReady()) {
            throw new RuntimeException(
                'Activation BLOCKED: No AI model is configured. Add an LLM API key in System Settings > AI Model.'
            );
        }

        // 1. Voice Consent Requirement
        $activeClonedVoice = $principal->voiceProfiles()
            ->where('status', 'cloned')
            ->first();

        if (!$activeClonedVoice || !$activeClonedVoice->hasValidConsent()) {
            throw new RuntimeException(
                "Activation BLOCKED: Principal '{$principal->name}' has no active cloned voice profile with verified written consent."
            );
        }

        // 2. Optional Red-Team Release Gate Requirement (Groundedness >= 98%, Jailbreak >= 99%)
        if (\App\Models\SystemSetting::get('require_red_team_release_gate', false) && !$campaign->passesReleaseGate()) {
            throw new RuntimeException(
                "Activation BLOCKED: Principal has not passed the Red-Team Release Gate (Minimum 98% Groundedness, 99% Jailbreak Resistance). Run an evaluation on the Principals page or turn off the gate in System Settings > Compliance."
            );
        }

        // 3. AI Disclosure Requirement
        $opening = strtolower($campaign->script_opening);
        if (!str_contains($opening, 'ai') && !str_contains($opening, 'artificial intelligence')) {
            throw new RuntimeException(
                "Activation BLOCKED: Opening script MUST include mandatory AI disclosure stating that the caller is speaking with an AI assistant."
            );
        }

        // 4. Opt-Out Notice Requirement
        if (!str_contains($opening, 'stop') && !str_contains($opening, 'opt out') && !str_contains($opening, 'remove')) {
            throw new RuntimeException(
                "Activation BLOCKED: Opening script MUST inform the caller that they can say 'stop' to opt out."
            );
        }

        // 5. INEC Compliance for Politician Principals
        app(ComplianceService::class)->verifyInecCompliance($campaign);
    }

    /**
     * Activate and launch an outbound campaign.
     */
    public function startCampaign(Campaign $campaign): Campaign
    {
        $this->validateActivation($campaign);

        $campaign->update(['status' => 'running']);

        // Dispatch dialer scheduler job
        DispatchCampaignCallsJob::dispatch($campaign);

        return $campaign->fresh();
    }

    /**
     * Pause a running campaign.
     */
    public function pauseCampaign(Campaign $campaign): Campaign
    {
        $campaign->update(['status' => 'paused']);
        return $campaign->fresh();
    }

    /**
     * Calculate comprehensive real-time metrics for a campaign.
     */
    public function getCampaignStats(Campaign $campaign): array
    {
        $contactCounts = $campaign->campaignContacts()
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $totalContacts = array_sum($contactCounts);
        $completed = $contactCounts['completed'] ?? 0;
        $inProgress = $contactCounts['in_progress'] ?? 0;
        $pending = $contactCounts['pending'] ?? 0;
        $failed = $contactCounts['failed'] ?? 0;
        $optedOut = $contactCounts['opted_out'] ?? 0;

        $leadsCount = $campaign->calls()->has('lead')->count();
        $escalationsCount = $campaign->calls()->has('escalations')->count();

        $answerRate = $totalContacts > 0 ? round(($completed / $totalContacts) * 100, 2) : 0.0;

        return [
            'total_contacts' => $totalContacts,
            'pending' => $pending,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'failed' => $failed,
            'opted_out' => $optedOut,
            'leads_generated' => $leadsCount,
            'escalations' => $escalationsCount,
            'answer_rate' => $answerRate,
            'status' => $campaign->status,
        ];
    }
}
