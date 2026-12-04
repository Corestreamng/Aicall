<?php

namespace App\Jobs;

use App\Models\Call;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Services\Telephony\AfricasTalkingClient;
use App\Support\Integrations;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Places a real outbound call through Africa's Talking.
 * The conversation itself is driven by the voice callback (VoiceConversationService).
 */
class ExecuteOutboundCallJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public Campaign $campaign,
        public Contact $contact,
        public CampaignContact $campaignContact
    ) {
    }

    public function handle(AfricasTalkingClient $client): void
    {
        $call = Call::create([
            'principal_id' => $this->campaign->principal_id,
            'campaign_id' => $this->campaign->id,
            'contact_id' => $this->contact->id,
            'direction' => 'outbound',
            'caller_phone' => Integrations::get('africas_talking_phone_number') ?? '',
            'callee_phone' => $this->contact->phone,
            'telephony_provider' => 'africas_talking',
            'status' => 'queued',
        ]);

        try {
            $sessionId = $client->placeCall($this->contact->phone, "call-{$call->id}");
            $call->update(['telephony_session_id' => $sessionId, 'status' => 'ringing']);
            $this->campaignContact->update(['status' => 'in_progress']);
            Log::info("Campaign #{$this->campaign->id}: dialing {$this->contact->phone} (session {$sessionId}).");
        } catch (\Throwable $e) {
            $call->update(['status' => 'failed', 'outcome' => mb_substr($e->getMessage(), 0, 250), 'ended_at' => now()]);
            $this->campaignContact->update([
                'status' => 'failed',
                'next_attempt_at' => now()->addMinutes(30),
            ]);
            Log::error("Campaign #{$this->campaign->id}: outbound call to {$this->contact->phone} failed: " . $e->getMessage());
        }
    }
}
