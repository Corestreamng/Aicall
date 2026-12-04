<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Services\Telephony\VoiceConversationService;
use App\Support\Integrations;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Public webhooks for Africa's Talking.
 *   Callback URL: /api/v1/telephony/africastalking/voice
 *   Events URL:   /api/v1/telephony/africastalking/events
 */
class AfricasTalkingVoiceController extends Controller
{
    public function __construct(
        protected VoiceConversationService $conversation
    ) {
    }

    protected function authorized(Request $request): bool
    {
        $token = Integrations::get('telephony_webhook_secret');

        return !$token || hash_equals($token, (string) $request->query('token', ''));
    }

    public function voice(Request $request): Response
    {
        if (!$this->authorized($request)) {
            return response('Forbidden', 403);
        }

        try {
            $xml = $this->conversation->handle($request->all());
        } catch (\Throwable $e) {
            Log::error("Africa's Talking voice callback failed: " . $e->getMessage(), ['payload' => $request->all()]);
            $xml = '<?xml version="1.0" encoding="UTF-8"?><Response><Say voice="woman">We are sorry, the assistant is temporarily unavailable. Please try again later. Goodbye.</Say></Response>';
        }

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function events(Request $request): Response
    {
        if (!$this->authorized($request)) {
            return response('Forbidden', 403);
        }

        $payload = $request->all();
        Log::info("Africa's Talking call event", $payload);

        $sessionId = (string) ($payload['sessionId'] ?? '');
        if ($sessionId !== '') {
            $call = Call::where('telephony_session_id', $sessionId)->first();
            $state = strtolower((string) ($payload['callSessionState'] ?? $payload['status'] ?? ''));

            if ($call && in_array($state, ['ringing', 'answered', 'active'], true) && $call->status === 'queued') {
                $call->update(['status' => $state === 'ringing' ? 'ringing' : 'in_progress']);
            }

            if ((string) ($payload['isActive'] ?? '') === '0') {
                $this->conversation->handle($payload);
            }
        }

        return response('', 200);
    }
}
