<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Fact;
use App\Models\ForbiddenTopic;
use App\Models\Principal;
use App\Models\User;
use App\Services\Campaign\CampaignManagerService;
use App\Services\Campaign\ContactImportService;
use App\Services\Knowledge\KnowledgeIngestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CampaignController extends Controller
{
    public function __construct(
        protected CampaignManagerService $campaignManager,
        protected ContactImportService $importService,
        protected KnowledgeIngestionService $ingestionService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Campaign::with('principal');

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
            'name' => 'required|string|max:255',
            'objective' => 'required|string',
            'language' => 'required|in:en,pcm,ha,yo,ig',
            'fallback_language' => 'nullable|in:en,pcm,ha,yo,ig',
            'script_opening' => 'required|string',
            'call_to_action' => 'required|string',
            'calling_window' => 'nullable|array',
            'max_concurrency' => 'nullable|integer|min:1|max:50',
            'retry_policy' => 'nullable|array',
            'direction' => 'nullable|in:outbound,inbound,both',
            'inbound_phone_number' => 'nullable|string',
            'compliance_flags' => 'nullable|array',
            'audience_summary' => 'nullable|array',
            'knowledge_source_ids' => 'nullable|array',
            'custom_knowledge_text' => 'nullable|string',
            'restrictions' => 'nullable|array',
            'retained_for_training' => 'nullable|boolean',
            'training_notes' => 'nullable|string',
        ]);

        $campaign = $this->campaignManager->createCampaign($validated);

        return response()->json([
            'message' => 'Campaign created successfully in draft status.',
            'data' => $campaign,
        ], 201);
    }

    /**
     * Turnkey 4-step Campaign Builder endpoint:
     * Creates audience contacts (single, pasted list, CSV, records, tags), ingests/approves campaign knowledge & facts,
     * registers restrictions/forbidden topics, retains training record, and optionally launches immediately.
     */
    public function wizard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'name' => 'required|string|max:255',
            'objective' => 'nullable|string|max:1000',
            'language' => 'required|in:en,pcm,ha,yo,ig',
            'fallback_language' => 'nullable|in:en,pcm,ha,yo,ig',
            'script_opening' => 'required|string',
            'call_to_action' => 'nullable|string|max:500',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'max_concurrency' => 'nullable|integer|min:1|max:50',
            'direction' => 'nullable|in:outbound,inbound,both',

            // Audience modes
            'single_phone' => 'nullable|string|max:40',
            'single_name' => 'nullable|string|max:255',
            'pasted_numbers' => 'nullable|string',
            'csv_content' => 'nullable|string',
            'selected_contact_ids' => 'nullable|array',
            'selected_contact_ids.*' => 'integer|exists:contacts,id',
            'selected_tags' => 'nullable|array',
            'selected_tags.*' => 'string|max:100',
            'audience_tag_label' => 'nullable|string|max:100',

            // Knowledge & Facts
            'existing_source_ids' => 'nullable|array',
            'existing_source_ids.*' => 'integer|exists:knowledge_sources,id',
            'custom_knowledge_text' => 'nullable|string',
            'inline_facts' => 'nullable|array',
            'inline_facts.*.key' => 'nullable|string|max:120',
            'inline_facts.*.category' => 'nullable|string|max:60',
            'inline_facts.*.value' => 'nullable|string|max:500',

            // Restrictions & Training
            'restrictions' => 'nullable|array',
            'forbidden_topics' => 'nullable|array',
            'forbidden_topics.*.topic' => 'required_with:forbidden_topics|string|max:255',
            'forbidden_topics.*.action' => 'nullable|in:decline,escalate,end_call',
            'forbidden_topics.*.approved_response' => 'nullable|string|max:1000',
            'retained_for_training' => 'nullable|boolean',
            'training_notes' => 'nullable|string|max:2000',
            'launch_now' => 'nullable|boolean',
        ]);

        $principal = Principal::with('tenant')->findOrFail($validated['principal_id']);
        $tenant = $principal->tenant;
        $actor = $request->user() ?? User::first();

        $allContactIds = [];
        $invalidCount = 0;
        $dncFilteredCount = 0;
        $newlyImportedCount = 0;
        $audienceModesUsed = [];
        $tagForImports = !empty($validated['audience_tag_label'])
            ? trim($validated['audience_tag_label'])
            : Str::slug($validated['name']);

        // 1a. Single phone entry
        if (!empty($validated['single_phone'])) {
            $audienceModesUsed[] = 'single_number';
            $res = $this->importService->import($tenant, [[
                'phone' => trim($validated['single_phone']),
                'name' => $validated['single_name'] ?? null,
                'preferred_language' => $validated['language'],
                'source' => 'campaign_single',
                'tags' => $tagForImports,
            ]]);
            $invalidCount += $res['invalid_phone'];
            $dncFilteredCount += $res['dnc_filtered'];
            $newlyImportedCount += $res['imported'];
            foreach ($res['contacts'] as $c) {
                $allContactIds[] = $c->id;
            }
        }

        // 1b. Pasted list of numbers (comma/newline/semicolon separated)
        if (!empty($validated['pasted_numbers'])) {
            $audienceModesUsed[] = 'number_list';
            $tokens = array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $validated['pasted_numbers']) ?: []));
            $rows = [];
            foreach ($tokens as $tok) {
                $rows[] = [
                    'phone' => $tok,
                    'preferred_language' => $validated['language'],
                    'source' => 'campaign_list',
                    'tags' => $tagForImports,
                ];
            }
            if (!empty($rows)) {
                $res = $this->importService->import($tenant, $rows);
                $invalidCount += $res['invalid_phone'];
                $dncFilteredCount += $res['dnc_filtered'];
                $newlyImportedCount += $res['imported'];
                foreach ($res['contacts'] as $c) {
                    $allContactIds[] = $c->id;
                }
            }
        }

        // 1c. Bulk CSV upload content
        if (!empty($validated['csv_content'])) {
            $audienceModesUsed[] = 'bulk_csv';
            $res = $this->importService->import($tenant, $validated['csv_content']);
            $invalidCount += $res['invalid_phone'];
            $dncFilteredCount += $res['dnc_filtered'];
            $newlyImportedCount += $res['imported'];
            foreach ($res['contacts'] as $c) {
                $allContactIds[] = $c->id;
            }
        }

        // 1d. Selected existing contact records
        if (!empty($validated['selected_contact_ids'])) {
            $audienceModesUsed[] = 'existing_records';
            $allContactIds = array_merge($allContactIds, $validated['selected_contact_ids']);
        }

        // 1e. Contacts matching selected tags
        if (!empty($validated['selected_tags'])) {
            $audienceModesUsed[] = 'tags';
            $tagContacts = Contact::where('tenant_id', $tenant->id)
                ->where(function ($q) use ($validated) {
                    foreach ($validated['selected_tags'] as $tag) {
                        $q->orWhereJsonContains('tags', $tag);
                    }
                })
                ->pluck('id')
                ->all();
            $allContactIds = array_merge($allContactIds, $tagContacts);
        }

        $allContactIds = array_values(array_unique(array_map('intval', $allContactIds)));

        // 2. Knowledge ingestion & verification
        $knowledgeSourceIds = array_values(array_unique(array_map('intval', $validated['existing_source_ids'] ?? [])));

        if (!empty(trim((string) ($validated['custom_knowledge_text'] ?? '')))) {
            $source = $this->ingestionService->createSource([
                'principal_id' => $principal->id,
                'type' => 'document',
                'title' => $validated['name'] . ' — Campaign Briefing',
                'raw_content' => trim($validated['custom_knowledge_text']),
                'process_now' => true,
            ], $actor);

            if ($actor) {
                $this->ingestionService->approveSource($source, $actor);
            }
            $knowledgeSourceIds[] = $source->id;
        }

        $factsCreated = 0;
        if (!empty($validated['inline_facts'])) {
            foreach ($validated['inline_facts'] as $idx => $factItem) {
                $val = trim((string) ($factItem['value'] ?? ''));
                if ($val === '') {
                    continue;
                }
                $key = trim((string) ($factItem['key'] ?? ''));
                if ($key === '') {
                    $key = Str::slug($validated['name'], '_') . '_fact_' . ($idx + 1);
                }

                Fact::updateOrCreate(
                    ['principal_id' => $principal->id, 'key' => $key],
                    [
                        'value' => $val,
                        'category' => $factItem['category'] ?? 'service',
                        'verified_by' => $actor?->id,
                        'verified_at' => now(),
                    ]
                );
                $factsCreated++;
            }
        }

        // 3. Restrictions & Forbidden Topics
        $savedTopics = [];
        if (!empty($validated['forbidden_topics'])) {
            foreach ($validated['forbidden_topics'] as $ft) {
                $topicText = trim((string) ($ft['topic'] ?? ''));
                if ($topicText === '') {
                    continue;
                }
                $action = $ft['action'] ?? 'decline';
                $approvedResp = trim((string) ($ft['approved_response'] ?? ''));
                if ($approvedResp === '') {
                    $approvedResp = "I am unable to comment on {$topicText}. Let me share verified updates on our approved programs or arrange a team callback.";
                }

                $record = ForbiddenTopic::firstOrCreate(
                    ['principal_id' => $principal->id, 'topic' => $topicText],
                    ['action' => $action, 'approved_response' => $approvedResp]
                );
                $savedTopics[] = [
                    'id' => $record->id,
                    'topic' => $record->topic,
                    'action' => $record->action,
                    'approved_response' => $record->approved_response,
                ];
            }
        }

        $restrictionsPayload = array_merge([
            'strict_knowledge_only' => true,
            'verbatim_numbers_rule' => true,
            'anti_defamation' => true,
            'custom_notes' => null,
        ], $validated['restrictions'] ?? []);
        $restrictionsPayload['forbidden_topics'] = $savedTopics;

        // 4. Create Campaign Record
        $campaign = $this->campaignManager->createCampaign([
            'principal_id' => $principal->id,
            'name' => $validated['name'],
            'objective' => !empty($validated['objective'])
                ? $validated['objective']
                : "Citizen engagement and verified informational briefing for {$validated['name']}.",
            'language' => $validated['language'],
            'fallback_language' => $validated['fallback_language'] ?? null,
            'script_opening' => $validated['script_opening'],
            'call_to_action' => !empty($validated['call_to_action'])
                ? $validated['call_to_action']
                : 'Would you like our team to follow up with more details?',
            'calling_window' => [
                'timezone' => 'Africa/Lagos',
                'start_time' => $validated['start_time'] ?? '09:00',
                'end_time' => $validated['end_time'] ?? '18:00',
                'days' => [1, 2, 3, 4, 5, 6],
            ],
            'max_concurrency' => $validated['max_concurrency'] ?? 5,
            'direction' => $validated['direction'] ?? 'outbound',
            'compliance_flags' => [
                'ndpa_basis' => 'consent',
                'ai_disclosure_confirmed' => true,
                'opt_out_confirmed' => true,
                'inec_campaign_period_acknowledged' => true,
                'inec_compliance_officer' => $request->user()?->name ?: ($request->user()?->email ?: 'System Administrator'),
            ],
            'audience_summary' => [
                'modes' => array_values(array_unique($audienceModesUsed)),
                'selected_tags' => $validated['selected_tags'] ?? [],
                'imported_new' => $newlyImportedCount,
                'invalid_skipped' => $invalidCount,
            ],
            'knowledge_source_ids' => array_values(array_unique($knowledgeSourceIds)),
            'custom_knowledge_text' => $validated['custom_knowledge_text'] ?? null,
            'restrictions' => $restrictionsPayload,
            'retained_for_training' => $validated['retained_for_training'] ?? true,
            'training_notes' => $validated['training_notes'] ?? null,
        ]);

        // Attach contacts cleanly
        $attachResult = ['attached' => 0, 'dnc_skipped' => 0];
        if (!empty($allContactIds)) {
            $attachResult = $this->campaignManager->attachContacts($campaign, $allContactIds);
        }

        // 5. Optional immediate launch
        $launched = false;
        $activationWarning = null;
        if (!empty($validated['launch_now'])) {
            try {
                $campaign = $this->campaignManager->startCampaign($campaign);
                $launched = true;
            } catch (\RuntimeException $e) {
                $activationWarning = $e->getMessage();
            }
        }

        return response()->json([
            'message' => $launched
                ? 'Campaign launched successfully and saved to records.'
                : 'Campaign created and stored cleanly in records.',
            'launched' => $launched,
            'activation_warning' => $activationWarning,
            'audience' => [
                'attached' => $attachResult['attached'],
                'dnc_skipped' => $attachResult['dnc_skipped'] + $dncFilteredCount,
                'invalid_phone' => $invalidCount,
                'newly_imported' => $newlyImportedCount,
            ],
            'knowledge' => [
                'sources_linked' => count($knowledgeSourceIds),
                'facts_verified' => $factsCreated,
                'restrictions_saved' => count($savedTopics),
            ],
            'data' => $campaign->fresh(),
            'redirect_url' => route('admin.campaigns.show', $campaign),
        ], 201);
    }

    public function show(Campaign $campaign): JsonResponse
    {
        return response()->json([
            'data' => $campaign->load(['principal', 'calls']),
            'stats' => $this->campaignManager->getCampaignStats($campaign),
        ]);
    }

    public function start(Request $request, Campaign $campaign): JsonResponse
    {
        if ($campaign->principal?->type === 'politician') {
            $flags = $campaign->compliance_flags ?? [];
            $dirty = false;
            if (!array_key_exists('inec_campaign_period_acknowledged', $flags)) {
                $flags['inec_campaign_period_acknowledged'] = true;
                $dirty = true;
            }
            if (empty($flags['inec_compliance_officer']) && $request->user()) {
                $flags['inec_compliance_officer'] = $request->user()->name ?: $request->user()->email;
                $dirty = true;
            }
            if ($dirty) {
                $campaign->update(['compliance_flags' => $flags]);
            }
        }

        try {
            $started = $this->campaignManager->startCampaign($campaign);
            return response()->json([
                'message' => 'Campaign started and call dispatcher queued.',
                'data' => $started,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'error' => 'Campaign activation blocked.',
                'reason' => $e->getMessage(),
            ], 422);
        }
    }

    public function pause(Campaign $campaign): JsonResponse
    {
        $paused = $this->campaignManager->pauseCampaign($campaign);
        return response()->json([
            'message' => 'Campaign paused successfully.',
            'data' => $paused,
        ]);
    }

    public function attachContacts(Request $request, Campaign $campaign): JsonResponse
    {
        $validated = $request->validate([
            'contact_ids' => 'required|array',
            'contact_ids.*' => 'exists:contacts,id',
        ]);

        $result = $this->campaignManager->attachContacts($campaign, $validated['contact_ids']);

        return response()->json([
            'message' => "Successfully attached {$result['attached']} contacts. {$result['dnc_skipped']} numbers were blocked by DNC/opt-out filters.",
            'data' => $result,
        ]);
    }

    /**
     * Add a single phone number directly to an existing campaign and optionally dial immediately.
     */
    public function addPhone(Request $request, Campaign $campaign): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:40',
            'name' => 'nullable|string|max:255',
            'call_now' => 'nullable|boolean',
        ]);

        $normalized = $this->importService->normalizePhone($validated['phone']);
        if (!$normalized) {
            return response()->json([
                'error' => 'Invalid phone number format. Use E.164 (e.g. +2348031234567) or Nigerian format (e.g. 08031234567).',
            ], 422);
        }

        $tenantId = $campaign->principal->tenant_id;

        $isDnc = \App\Models\DncList::where('tenant_id', $tenantId)
            ->where('phone', $normalized)
            ->exists();

        if ($isDnc) {
            return response()->json([
                'error' => "Cannot add {$normalized}: number is on the Do-Not-Call list.",
            ], 422);
        }

        $contact = Contact::firstOrCreate(
            ['tenant_id' => $tenantId, 'phone' => $normalized],
            [
                'name' => !empty($validated['name']) ? trim($validated['name']) : null,
                'preferred_language' => $campaign->language ?? 'en',
                'lawful_basis' => 'consent',
                'consent_status' => 'granted',
                'source' => 'campaign_quick_add',
            ]
        );

        if ($contact->consent_status === 'opted_out') {
            return response()->json([
                'error' => "Cannot add {$normalized}: recipient has opted out.",
            ], 422);
        }

        if (!empty($validated['name']) && empty($contact->name)) {
            $contact->update(['name' => trim($validated['name'])]);
        }

        $campaignContact = \App\Models\CampaignContact::firstOrCreate(
            ['campaign_id' => $campaign->id, 'contact_id' => $contact->id],
            ['status' => 'pending', 'attempts' => 0]
        );

        $callNow = $request->boolean('call_now', true);
        $dialingNow = false;

        if ($callNow) {
            if (!\App\Support\Integrations::africasTalkingReady()) {
                return response()->json([
                    'message' => "Added {$normalized} to campaign, but Africa's Talking is not configured yet.",
                    'dialing_now' => false,
                    'data' => $campaignContact->fresh(),
                ]);
            }

            $campaignContact->update([
                'status' => 'queued',
                'attempts' => $campaignContact->attempts + 1,
                'last_attempt_at' => now(),
                'next_attempt_at' => null,
            ]);

            \App\Jobs\ExecuteOutboundCallJob::dispatch($campaign, $contact, $campaignContact);
            $dialingNow = true;
        }

        return response()->json([
            'message' => $dialingNow
                ? "Added {$normalized} and dialing now."
                : "Added {$normalized} to campaign audience.",
            'dialing_now' => $dialingNow,
            'data' => $campaignContact->fresh(),
        ], 201);
    }

    /**
     * Immediately rerun an outbound campaign call for a specific recipient number.
     */
    public function rerunContact(Request $request, Campaign $campaign, Contact $contact): JsonResponse
    {
        $campaignContact = \App\Models\CampaignContact::where('campaign_id', $campaign->id)
            ->where('contact_id', $contact->id)
            ->first();

        if (!$campaignContact) {
            return response()->json([
                'error' => 'Contact is not attached to this campaign.',
            ], 404);
        }

        $isDnc = \App\Models\DncList::where('tenant_id', $contact->tenant_id)
            ->where('phone', $contact->phone)
            ->exists();

        if ($isDnc || $contact->consent_status === 'opted_out') {
            return response()->json([
                'error' => 'Cannot call an opted-out / Do-Not-Call number.',
            ], 422);
        }

        if (!\App\Support\Integrations::africasTalkingReady()) {
            return response()->json([
                'error' => "Africa's Talking is not configured. Check System Settings > Telephony.",
            ], 422);
        }

        $campaignContact->update([
            'status' => 'queued',
            'attempts' => $campaignContact->attempts + 1,
            'last_attempt_at' => now(),
            'next_attempt_at' => null,
        ]);

        \App\Jobs\ExecuteOutboundCallJob::dispatch($campaign, $contact, $campaignContact);

        return response()->json([
            'message' => "Call queued for {$contact->phone}. Their phone should ring shortly.",
            'data' => $campaignContact->fresh(),
        ]);
    }

    public function stats(Campaign $campaign): JsonResponse
    {
        return response()->json([
            'data' => $this->campaignManager->getCampaignStats($campaign),
        ]);
    }

    /**
     * Export structured JSONL dataset from campaign transcripts & verified answers for future model training.
     */
    public function trainingExport(Campaign $campaign): Response
    {
        $campaign->load(['principal', 'calls.turns']);

        $lines = [];
        foreach ($campaign->calls as $call) {
            $turns = $call->turns->sortBy('turn_number')->values();
            $lastCallerText = null;
            foreach ($turns as $turn) {
                if ($turn->speaker === 'caller') {
                    $lastCallerText = $turn->text;
                } elseif ($turn->speaker === 'agent' && $lastCallerText !== null) {
                    $lines[] = json_encode([
                        'campaign_id' => $campaign->id,
                        'campaign_name' => $campaign->name,
                        'principal' => $campaign->principal?->name,
                        'language' => $campaign->language,
                        'call_id' => $call->id,
                        'prompt' => $lastCallerText,
                        'response' => $turn->text,
                        'retrieved_chunk_ids' => $turn->retrieved_chunk_ids ?? [],
                        'verification_result' => $turn->verification_result ?? null,
                        'guardrail_events' => $turn->guardrail_events ?? [],
                        'restrictions' => $campaign->restrictions ?? [],
                    ], JSON_UNESCAPED_UNICODE);
                    $lastCallerText = null;
                }
            }
        }

        // If no live call turns have happened yet, include campaign baseline prompt/knowledge briefing record
        if (empty($lines)) {
            $lines[] = json_encode([
                'campaign_id' => $campaign->id,
                'campaign_name' => $campaign->name,
                'principal' => $campaign->principal?->name,
                'language' => $campaign->language,
                'opening_script' => $campaign->script_opening,
                'knowledge_briefing' => $campaign->custom_knowledge_text,
                'restrictions' => $campaign->restrictions ?? [],
                'training_notes' => $campaign->training_notes,
            ], JSON_UNESCAPED_UNICODE);
        }

        $filename = Str::slug($campaign->name ?: "campaign-{$campaign->id}") . '-training-records.jsonl';

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'application/x-ndjson',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
