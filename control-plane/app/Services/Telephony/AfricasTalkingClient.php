<?php

namespace App\Services\Telephony;

use App\Support\Integrations;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Live Africa's Talking Voice API client (outbound dialing).
 */
class AfricasTalkingClient
{
    public function endpoint(string $username): string
    {
        return $username === 'sandbox'
            ? 'https://voice.sandbox.africastalking.com/call'
            : 'https://voice.africastalking.com/call';
    }

    /**
     * Place an outbound call. Returns the Africa's Talking sessionId.
     * When the recipient answers, Africa's Talking requests the Callback URL configured on the number.
     */
    public function placeCall(string $to, ?string $clientRequestId = null): string
    {
        $username = Integrations::get('africas_talking_username');
        $apiKey = Integrations::get('africas_talking_api_key');
        $from = Integrations::get('africas_talking_phone_number');

        if (!$username || !$apiKey || !$from) {
            throw new RuntimeException("Africa's Talking is not configured. Add username, API key and phone number in System Settings > Telephony.");
        }

        $payload = ['username' => $username, 'from' => $from, 'to' => $to];
        if ($clientRequestId) {
            $payload['clientRequestId'] = $clientRequestId;
        }

        $response = Http::withOptions(Integrations::httpOptions())
            ->withHeaders(['apiKey' => $apiKey, 'Accept' => 'application/json'])
            ->asForm()
            ->timeout(20)
            ->post($this->endpoint($username), $payload);

        if (!$response->successful()) {
            throw new RuntimeException("Africa's Talking call request failed ({$response->status()}): {$response->body()}");
        }

        $entry = $response->json('entries.0', []);
        $error = $response->json('errorMessage');

        if (($error && $error !== 'None') || empty($entry['sessionId']) || ($entry['sessionId'] ?? '') === 'None') {
            $status = $entry['status'] ?? 'Unknown';
            throw new RuntimeException("Africa's Talking rejected the call: " . ($error && $error !== 'None' ? $error : $status));
        }

        return (string) $entry['sessionId'];
    }
}
