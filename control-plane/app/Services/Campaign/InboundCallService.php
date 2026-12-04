<?php

namespace App\Services\Campaign;

use App\Models\Call;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Escalation;
use App\Models\Lead;
use App\Models\Principal;
use App\Services\Chat\ChatPipeline;
use Illuminate\Support\Facades\Log;

class InboundCallService
{
    public function __construct(
        protected ChatPipeline $chatPipeline
    ) {
    }

    /**
     * Handle incoming phone call routing and initialization.
     *
     * @param string $callerPhone
     * @param string $destinationPhone
     * @param string $provider
     * @param string|null $providerSessionId
     * @return array{call: Call, greeting: string}
     */
    public function handleIncomingCall(
        string $callerPhone,
        string $destinationPhone,
        string $provider = 'africas_talking',
        ?string $providerSessionId = null
    ): array {
        // 1. Resolve Principal and/or Campaign
        $campaign = Campaign::where('inbound_phone_number', $destinationPhone)->first();
        if ($campaign) {
            $principal = $campaign->principal;
        } else {
            $principal = Principal::first(); // Fallback to primary active principal
        }

        if (!$principal) {
            throw new \RuntimeException("No active Principal configured for incoming line {$destinationPhone}");
        }

        // 2. Identify or create contact
        $contact = Contact::firstOrCreate(
            ['tenant_id' => $principal->tenant_id, 'phone' => $callerPhone],
            [
                'lawful_basis' => 'legitimate_interest',
                'consent_status' => 'granted',
                'source' => 'inbound_call',
            ]
        );

        // 3. Create Inbound Call record
        $call = Call::create([
            'principal_id' => $principal->id,
            'campaign_id' => $campaign?->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'caller_phone' => $callerPhone,
            'callee_phone' => $destinationPhone,
            'telephony_provider' => $provider,
            'telephony_session_id' => $providerSessionId,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        // Mandatory AI disclosure on inbound call opening
        $greeting = "Hello! Thank you for calling the office of {$principal->name}, {$principal->title_role}. I am an AI assistant speaking on their behalf. How may I help you today? Please note that you can say stop at any time to be removed from our records.";

        return [
            'call' => $call,
            'greeting' => $greeting,
        ];
    }

    /**
     * Process an inbound conversational turn.
     */
    public function processInboundTurn(Call $call, string $callerMessage, int $turnNumber = 1): array
    {
        $principal = $call->principal;
        $campaign = $call->campaign;
        $contact = $call->contact;

        $result = $this->chatPipeline->processTurn(
            principal: $principal,
            callerText: $callerMessage,
            campaign: $campaign,
            call: $call,
            contact: $contact,
            turnNumber: $turnNumber,
            language: $campaign?->language ?? 'en'
        );

        // Capture leads if caller expresses interest or requests a callback
        $lower = strtolower($callerMessage);
        if (str_contains($lower, 'call me back') || str_contains($lower, 'schedule a callback') || str_contains($lower, 'speak with a person')) {
            Lead::firstOrCreate(
                ['call_id' => $call->id],
                [
                    'contact_id' => $contact?->id,
                    'interest_level' => 'high',
                    'callback_requested' => true,
                    'notes' => 'Inbound caller requested team follow-up: ' . substr($callerMessage, 0, 200),
                ]
            );
        }

        return $result;
    }
}
