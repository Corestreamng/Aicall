<?php

namespace Tests\Feature;

use App\Jobs\ExecuteOutboundCallJob;
use App\Models\Call;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\SystemSetting;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AfricasTalkingVoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        Storage::fake('public');
        SystemSetting::seedDefaultsIfEmpty();
        SystemSetting::set('elevenlabs_api_key', 'test-eleven-key', 'speech', 'secret');
        SystemSetting::set('africas_talking_username', 'corestream', 'telephony', 'string');
        SystemSetting::set('africas_talking_api_key', 'test-at-key', 'telephony', 'secret');
        SystemSetting::set('africas_talking_phone_number', '+2347080629843', 'telephony', 'string');
    }

    protected function fakeProviders(string $transcript = 'How many kilometers of feeder roads did the Governor pledge?'): void
    {
        Http::fake([
            'api.elevenlabs.io/v1/text-to-speech/*' => Http::response('ID3-fake-mp3-bytes', 200, ['Content-Type' => 'audio/mpeg']),
            'api.elevenlabs.io/v1/speech-to-text' => Http::response(['text' => $transcript], 200),
            'recordings.example.com/*' => Http::response('caller-audio-bytes', 200),
            'voice.africastalking.com/call' => Http::response([
                'entries' => [['phoneNumber' => '+2348031112233', 'sessionId' => 'ATVId_out_1', 'status' => 'Queued']],
                'errorMessage' => 'None',
            ], 200),
        ]);
    }

    public function test_inbound_call_greets_with_ai_disclosure_in_consented_voice_and_records(): void
    {
        $this->fakeProviders();

        $response = $this->post('/api/v1/telephony/africastalking/voice', [
            'isActive' => '1',
            'sessionId' => 'ATVId_in_1',
            'direction' => 'Inbound',
            'callerNumber' => '+2348091234567',
            'destinationNumber' => '+2347080629843',
        ]);

        $response->assertStatus(200);
        $xml = $response->getContent();
        $this->assertStringContainsString('<Record', $xml);
        $this->assertStringContainsString('<Play url=', $xml);
        $this->assertStringContainsString('/api/v1/telephony/africastalking/voice', $xml);

        $call = Call::where('telephony_session_id', 'ATVId_in_1')->firstOrFail();
        $this->assertSame('inbound', $call->direction);
        $greeting = $call->turns()->first()->text;
        $this->assertStringContainsString('AI assistant', $greeting);
        $this->assertStringContainsString('stop', strtolower($greeting));
    }

    public function test_recorded_question_is_transcribed_answered_from_facts_and_logged(): void
    {
        $this->fakeProviders();

        $this->post('/api/v1/telephony/africastalking/voice', [
            'isActive' => '1', 'sessionId' => 'ATVId_in_2', 'direction' => 'Inbound',
            'callerNumber' => '+2348091234567', 'destinationNumber' => '+2347080629843',
        ])->assertStatus(200);

        $response = $this->post('/api/v1/telephony/africastalking/voice', [
            'isActive' => '1', 'sessionId' => 'ATVId_in_2',
            'recordingUrl' => 'https://recordings.example.com/a.mp3',
        ]);

        $response->assertStatus(200);
        $this->assertStringContainsString('<Record', $response->getContent());

        $call = Call::where('telephony_session_id', 'ATVId_in_2')->firstOrFail();
        $caller = $call->turns()->where('speaker', 'caller')->first();
        $this->assertNotNull($caller);
        $this->assertStringContainsString('feeder roads', $caller->text);
        $this->assertTrue($call->turns()->where('speaker', 'agent')->count() >= 2);

        // Hang-up notification finalises the record with transcript
        $this->post('/api/v1/telephony/africastalking/voice', [
            'isActive' => '0', 'sessionId' => 'ATVId_in_2', 'durationInSeconds' => '42', 'status' => 'Success',
        ])->assertStatus(200);

        $call->refresh();
        $this->assertSame('completed', $call->status);
        $this->assertSame(42, $call->duration);
        $this->assertStringContainsString('feeder roads', (string) $call->transcript);
    }

    public function test_caller_saying_stop_is_opted_out_and_call_ends(): void
    {
        $this->fakeProviders('Stop calling me, remove my number.');

        $this->post('/api/v1/telephony/africastalking/voice', [
            'isActive' => '1', 'sessionId' => 'ATVId_in_3', 'direction' => 'Inbound',
            'callerNumber' => '+2348095550000', 'destinationNumber' => '+2347080629843',
        ]);
        $response = $this->post('/api/v1/telephony/africastalking/voice', [
            'isActive' => '1', 'sessionId' => 'ATVId_in_3', 'recordingUrl' => 'https://recordings.example.com/b.mp3',
        ]);

        $this->assertStringNotContainsString('<Record', $response->getContent());
        $this->assertDatabaseHas('dnc_list', ['phone' => '+2348095550000']);
    }

    public function test_outbound_job_places_real_api_call_and_answer_triggers_greeting(): void
    {
        $this->fakeProviders();
        $campaign = Campaign::first();
        $contact = Contact::where('phone', '+2348031112233')->first();
        $pivot = CampaignContact::firstOrCreate(
            ['campaign_id' => $campaign->id, 'contact_id' => $contact->id],
            ['status' => 'queued', 'attempts' => 1]
        );

        (new ExecuteOutboundCallJob($campaign, $contact, $pivot))->handle(app(\App\Services\Telephony\AfricasTalkingClient::class));

        Http::assertSent(fn ($req) => str_contains($req->url(), 'voice.africastalking.com/call')
            && $req['to'] === '+2348031112233' && $req['from'] === '+2347080629843' && $req['username'] === 'corestream');

        $call = Call::where('telephony_session_id', 'ATVId_out_1')->firstOrFail();
        $this->assertSame('ringing', $call->status);

        $response = $this->post('/api/v1/telephony/africastalking/voice', [
            'isActive' => '1', 'sessionId' => 'ATVId_out_1', 'direction' => 'Outbound',
            'callerNumber' => '+2347080629843', 'destinationNumber' => '+2348031112233',
        ]);
        $this->assertStringContainsString('<Record', $response->getContent());
        $this->assertStringContainsString('<Redirect>', $response->getContent());
        $this->assertStringStartsWith($campaign->script_opening . ($campaign->call_to_action ? ' ' . $campaign->call_to_action : ''), $call->turns()->first()->text);
    }

    public function test_webhook_token_is_enforced_when_configured(): void
    {
        SystemSetting::set('telephony_webhook_secret', 's3cret', 'telephony', 'secret');
        $this->post('/api/v1/telephony/africastalking/voice', ['isActive' => '1', 'sessionId' => 'x'])->assertStatus(403);
        $this->post('/api/v1/telephony/africastalking/voice?token=s3cret', ['isActive' => '0', 'sessionId' => 'x'])->assertStatus(200);
        $this->post('/api/v1/telephony/africastalking/voice/s3cret', ['isActive' => '0', 'sessionId' => 'x'])->assertStatus(200);
    }
}
