<?php

namespace App\Services\Telephony;

use App\Models\Call;
use App\Models\CallTurn;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\Principal;
use App\Models\VoiceProfile;
use App\Services\Chat\ChatPipeline;
use App\Services\Voice\ElevenLabsService;
use App\Support\Integrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Turn-based live phone conversation over Africa's Talking Voice XML:
 *   answer -> AI disclosure greeting -> record caller -> transcribe -> grounded answer -> play reply -> record ...
 */
class VoiceConversationService
{
    public const MAX_SILENT_TURNS = 2;
    public const MAX_TURNS = 12;

    public function __construct(
        protected ChatPipeline $pipeline,
        protected ElevenLabsService $elevenLabs
    ) {
    }

    /** Main entry point for every Africa's Talking voice callback. Returns Voice XML. */
    public function handle(array $payload): string
    {
        $sessionId = (string) ($payload['sessionId'] ?? '');
        $isActive = (string) ($payload['isActive'] ?? '1');

        if ($sessionId === '') {
            return $this->xml('');
        }

        if ($isActive === '0') {
            $this->finalize($sessionId, $payload);
            return $this->xml('');
        }

        $call = Call::where('telephony_session_id', $sessionId)->first();

        if (!$call) {
            return $this->startCall($sessionId, $payload);
        }

        // Pre-registered outbound call answered for the first time: play the disclosure greeting.
        if (!$call->turns()->exists()) {
            $call->update(['status' => 'in_progress', 'started_at' => now()]);
            return $this->greet($call);
        }

        if (!empty($payload['recordingUrl'])) {
            return $this->handleRecording($call, (string) $payload['recordingUrl']);
        }

        // Repeated callback without a recording (caller stayed silent / pressed # immediately)
        return $this->handleSilence($call);
    }

    protected function startCall(string $sessionId, array $payload): string
    {
        $direction = strtolower((string) ($payload['direction'] ?? 'inbound')) === 'outbound' ? 'outbound' : 'inbound';
        $callerNumber = (string) ($payload['callerNumber'] ?? '');
        $destinationNumber = (string) ($payload['destinationNumber'] ?? '');

        $campaign = null;
        $contact = null;

        if ($direction === 'outbound') {
            // Outbound calls are pre-registered by ExecuteOutboundCallJob; match a pending record by recipient.
            $call = Call::where('direction', 'outbound')
                ->whereNull('telephony_session_id')
                ->where('callee_phone', $destinationNumber)
                ->latest('id')
                ->first();
            if ($call) {
                $call->update(['telephony_session_id' => $sessionId, 'status' => 'in_progress', 'started_at' => now()]);
                return $this->greet($call);
            }
        }

        $campaign = Campaign::where('status', 'running')
            ->whereIn('direction', ['inbound', 'both'])
            ->latest('id')
            ->first()
            ?? Campaign::where('status', 'running')->latest('id')->first()
            ?? Campaign::latest('id')->first();
        $principal = $campaign?->principal ?? Principal::where('status', 'active')->first() ?? Principal::first();

        if (!$principal) {
            return $this->xml($this->say('Thank you for calling. This line is not yet configured. Please try again later.'));
        }

        $remote = $direction === 'inbound' ? $callerNumber : $destinationNumber;
        if ($remote !== '') {
            $contact = Contact::firstOrCreate(
                ['tenant_id' => $principal->tenant_id, 'phone' => $remote],
                ['lawful_basis' => 'legitimate_interest', 'consent_status' => 'granted', 'source' => 'inbound_call']
            );
        }

        $call = Call::create([
            'principal_id' => $principal->id,
            'campaign_id' => $campaign?->id,
            'contact_id' => $contact?->id,
            'direction' => $direction,
            'caller_phone' => $callerNumber,
            'callee_phone' => $destinationNumber,
            'telephony_provider' => 'africas_talking',
            'telephony_session_id' => $sessionId,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return $this->greet($call);
    }

    protected function greet(Call $call): string
    {
        $call->loadMissing(['principal', 'campaign']);
        $principal = $call->principal;

        if ($call->campaign && $call->campaign->script_opening) {
            $greeting = trim($call->campaign->script_opening);
        } else {
            $greeting = "Hello, thank you for calling the office of {$principal->name}. I am an AI assistant speaking on their behalf. You can say stop at any time to opt out.";
        }

        $briefing = $this->spokenBriefing($call->campaign);
        if ($briefing !== '' && !str_contains(strtolower($greeting), strtolower(substr($briefing, 0, 40)))) {
            $greeting .= ' ' . $briefing;
        }

        if ($call->direction === 'outbound' && $call->campaign?->call_to_action) {
            $greeting .= ' ' . trim($call->campaign->call_to_action);
        }

        if (!preg_match('/(speak after|beep)/i', $greeting)) {
            $greeting .= str_ends_with($greeting, '?')
                ? ' Please speak after the beep.'
                : ' Do you have any questions about this? Please speak after the beep.';
        }

        CallTurn::create([
            'call_id' => $call->id,
            'turn_number' => 0,
            'speaker' => 'agent',
            'text' => $greeting,
        ]);

        $this->state($call, ['turn' => 1, 'strikes' => 0, 'silences' => 0]);

        return $this->xml($this->recordWithPrompt($call, $greeting));
    }

    protected function handleRecording(Call $call, string $recordingUrl): string
    {
        $state = $this->state($call);
        $language = $call->campaign?->language ?? 'en';

        $transcript = '';
        try {
            $audio = $this->downloadRecording($recordingUrl);
            if ($audio !== '') {
                $transcript = $this->elevenLabs->transcribe($audio, $language);
            }
        } catch (\Throwable $e) {
            Log::error("Call #{$call->id} transcription failed: " . $e->getMessage());
        }

        if (trim($transcript) === '') {
            Log::warning("Call #{$call->id} empty transcript from recording", ['recordingUrl' => $recordingUrl]);
            return $this->handleSilence($call);
        }

        Log::info("Call #{$call->id} caller spoke", ['transcript' => $transcript]);

        $call->loadMissing(['principal.forbiddenTopics', 'campaign', 'contact']);

        $result = $this->pipeline->processTurn(
            principal: $call->principal,
            callerText: $transcript,
            campaign: $call->campaign,
            call: $call,
            contact: $call->contact,
            turnNumber: (int) $state['turn'],
            strikes: (int) $state['strikes'],
            language: $language
        );

        $state['turn'] = (int) $state['turn'] + 1;
        $state['strikes'] = (int) ($result['strikes'] ?? $state['strikes']);
        $state['silences'] = 0;
        $this->state($call, $state);

        $answer = (string) ($result['answer'] ?? ChatPipeline::DECLINE_FALLBACK);

        if (!empty($result['end_call']) || $state['turn'] > self::MAX_TURNS) {
            if ($state['turn'] > self::MAX_TURNS && empty($result['end_call'])) {
                $answer .= ' Thank you for your time. Goodbye.';
            }
            return $this->xml($this->speak($call, $answer));
        }

        return $this->xml($this->recordWithPrompt($call, $answer));
    }

    protected function handleSilence(Call $call): string
    {
        $state = $this->state($call);
        $state['silences'] = (int) ($state['silences'] ?? 0) + 1;
        $this->state($call, $state);

        if ($state['silences'] > self::MAX_SILENT_TURNS) {
            return $this->xml($this->speak($call, 'I did not hear anything, so I will end the call now. Thank you, goodbye.'));
        }

        return $this->xml($this->recordWithPrompt($call, 'Sorry, I did not catch that. Please speak after the beep, then press the hash key.'));
    }

    protected function finalize(string $sessionId, array $payload): void
    {
        $call = Call::where('telephony_session_id', $sessionId)->first();
        if (!$call) {
            return;
        }

        $duration = (int) ($payload['durationInSeconds'] ?? 0);
        $atStatus = strtolower((string) ($payload['status'] ?? ''));
        $hangup = strtolower((string) ($payload['hangupCause'] ?? ''));

        $status = $call->status === 'opted_out' ? 'opted_out' : 'completed';
        if ($duration === 0 && $call->turns()->where('speaker', 'caller')->count() === 0) {
            $status = match (true) {
                str_contains($hangup, 'busy') => 'busy',
                str_contains($hangup, 'no_answer') || str_contains($hangup, 'noanswer') || str_contains($hangup, 'unanswered') => 'no_answer',
                $atStatus === 'failed' || str_contains($hangup, 'fail') => 'failed',
                default => $call->status === 'opted_out' ? 'opted_out' : 'completed',
            };
        }

        $transcript = $call->turns()->orderBy('turn_number')->get()
            ->map(fn ($t) => ucfirst($t->speaker) . ': ' . $t->text)
            ->implode("\n");

        $call->update([
            'status' => $status,
            'ended_at' => now(),
            'duration' => $duration ?: ($call->started_at ? (int) $call->started_at->diffInSeconds(now()) : 0),
            'transcript' => $transcript ?: null,
            'recording_path' => $payload['recordingUrl'] ?? $call->recording_path,
            'outcome' => $call->outcome ?? ($hangup ?: $atStatus ?: null),
        ]);

        if ($call->campaign_id && $call->contact_id) {
            $pivotStatus = in_array($status, ['completed', 'opted_out'], true) ? $status : $status;
            CampaignContact::where('campaign_id', $call->campaign_id)
                ->where('contact_id', $call->contact_id)
                ->update([
                    'status' => $pivotStatus,
                    'next_attempt_at' => in_array($status, ['busy', 'no_answer', 'failed'], true) ? now()->addMinutes(120) : null,
                ]);
        }

        Cache::forget($this->stateKey($call));
    }

    // ---------------------------------------------------------------- helpers

    protected function downloadRecording(string $url): string
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $response = Http::withOptions(Integrations::httpOptions())->timeout(15)->get($url);
                if ($response->successful() && strlen($response->body()) > 0) {
                    return $response->body();
                }
                Log::warning("Recording download attempt {$attempt} returned HTTP {$response->status()} for {$url}");
            } catch (\Throwable $e) {
                Log::warning("Recording download attempt {$attempt} failed for {$url}: " . $e->getMessage());
            }
            usleep(700000);
        }

        return '';
    }

    protected function voiceIdFor(Call $call): ?string
    {
        if (!Integrations::elevenLabsReady()) {
            return null;
        }

        $profile = VoiceProfile::where('principal_id', $call->principal_id)
            ->where('provider', 'elevenlabs')
            ->whereNotNull('provider_voice_id')
            ->latest('id')
            ->get()
            ->first(fn ($p) => $p->hasValidConsent());

        return $profile?->provider_voice_id;
    }

    /** Audio element: consented cloned voice via ElevenLabs, or the carrier's standard voice. */
    protected function speak(Call $call, string $text): string
    {
        $voiceId = $this->voiceIdFor($call);
        if ($voiceId) {
            try {
                $url = $this->elevenLabs->synthesizeToUrl($text, $voiceId, $call->campaign?->language ?? 'en');
                return '<Play url="' . e($url) . '"/>';
            } catch (\Throwable $e) {
                Log::warning("Call #{$call->id} ElevenLabs TTS failed, using carrier voice: " . $e->getMessage());
            }
        }

        return $this->say($text);
    }

    protected function say(string $text): string
    {
        return '<Say voice="woman" playBeep="false">' . e($text) . '</Say>';
    }

    protected function recordWithPrompt(Call $call, string $text): string
    {
        $callback = e(Integrations::voiceCallbackUrl());

        return $this->speak($call, $text)
            . '<Record finishOnKey="#" maxLength="12" timeout="2" trimSilence="true" playBeep="true" terminal="false" callbackUrl="' . $callback . '"/>';
    }

    /** Extract a concise, phone-friendly spoken summary (first 2 sentences, <= 340 chars) from campaign briefing/objective. */
    protected function spokenBriefing(?Campaign $campaign): string
    {
        if (!$campaign) {
            return '';
        }

        $raw = trim((string) ($campaign->custom_knowledge_text ?: $campaign->objective ?: ''));
        if ($raw === '') {
            return '';
        }

        // Collapse whitespace/newlines and strip markdown bullets
        $clean = preg_replace('/[\r\n]+/', ' ', $raw);
        $clean = preg_replace('/\s+[-*•]\s+/', ' ', (string) $clean);
        $clean = trim((string) preg_replace('/\s{2,}/', ' ', (string) $clean));

        // Take up to the first 2 complete sentences within 340 characters
        $sentences = preg_split('/(?<=[.!?])\s+/', $clean) ?: [$clean];
        $summary = '';
        foreach ($sentences as $sentence) {
            $candidate = trim($summary === '' ? $sentence : $summary . ' ' . $sentence);
            if (strlen($candidate) > 340 && $summary !== '') {
                break;
            }
            $summary = $candidate;
            if (substr_count($summary, '.') + substr_count($summary, '!') + substr_count($summary, '?') >= 2) {
                break;
            }
        }

        if (strlen($summary) > 360) {
            $summary = rtrim(substr($summary, 0, 357), " ,;:-") . '.';
        }

        return $summary;
    }

    protected function xml(string $actions): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><Response>' . $actions . '</Response>';
    }

    protected function stateKey(Call $call): string
    {
        return "voice_call_state:{$call->id}";
    }

    protected function state(Call $call, ?array $set = null): array
    {
        if ($set !== null) {
            Cache::put($this->stateKey($call), $set, now()->addHours(2));
            return $set;
        }

        return Cache::get($this->stateKey($call), ['turn' => 1, 'strikes' => 0, 'silences' => 0]);
    }
}
