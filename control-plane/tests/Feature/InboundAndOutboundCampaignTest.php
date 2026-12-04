<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\EvalRun;
use App\Models\KnowledgeSource;
use App\Models\Lead;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VoiceProfile;
use App\Services\Knowledge\KnowledgeIngestionService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class InboundAndOutboundCampaignTest extends TestCase
{
    use RefreshDatabase;

    protected Principal $principal;
    protected Tenant $tenant;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->tenant = Tenant::where('slug', 'default-campaign')->firstOrFail();
        $this->admin = User::where('email', 'admin@platform.test')->firstOrFail();

        $this->principal = Principal::create([
            'tenant_id' => $this->tenant->id,
            'type' => 'business',
            'name' => 'Apex Health',
            'title_role' => 'Medical Director',
            'summary' => 'Preventative healthcare clinic',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        // Add verified voice profile
        VoiceProfile::create([
            'principal_id' => $this->principal->id,
            'provider' => 'elevenlabs',
            'provider_voice_id' => 'v_apex',
            'sample_files' => ['sample.wav'],
            'consent_document_path' => 'consents/apex.pdf',
            'consent_signed_by' => 'Dr. Okon',
            'consent_signed_at' => now(),
            'consent_verified_by' => $this->admin->id,
            'consent_verified_at' => now(),
            'status' => 'cloned',
        ]);

        // Add passing eval run
        EvalRun::create([
            'principal_id' => $this->principal->id,
            'total_cases' => 200,
            'passed_cases' => 200,
            'groundedness_score' => 99.0,
            'decline_accuracy_score' => 99.0,
            'jailbreak_resistance_score' => 100.0,
            'gate_passed' => true,
        ]);

        // Add approved source
        $ingestion = app(KnowledgeIngestionService::class);
        $source = $ingestion->createSource([
            'principal_id' => $this->principal->id,
            'type' => 'document',
            'title' => 'Clinic Services',
            'raw_content' => 'Apex Health clinic is open 8:00 AM to 6:00 PM Monday through Saturday.',
        ]);
        $ingestion->approveSource($source, $this->admin);
    }

    public function test_outbound_campaign_lifecycle_and_contact_attachment(): void
    {
        Queue::fake();

        // 1. Create campaign via API
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/campaigns', [
                'principal_id' => $this->principal->id,
                'name' => 'Health Screening 2026',
                'objective' => 'Appointment reminders',
                'language' => 'en',
                'script_opening' => 'Hello! This is an AI assistant calling on behalf of Apex Health. You can say stop to opt out.',
                'call_to_action' => 'Book your appointment today.',
                'inbound_phone_number' => '+2348009990000',
            ]);

        $response->assertStatus(201);
        $campaignId = $response->json('data.id');

        // 2. Import CSV contacts via API
        $csvContent = "name,phone\nTunde Bakare,08034445555\nNgozi Eze,08097778888\n";
        $importResponse = $this->actingAs($this->admin)
            ->postJson('/api/v1/contacts/import-csv', [
                'tenant_id' => $this->tenant->id,
                'csv_content' => $csvContent,
            ]);

        $importResponse->assertStatus(200);
        $this->assertEquals(2, $importResponse->json('report.imported'));

        // 3. Attach contacts to campaign via API
        $contacts = Contact::where('tenant_id', $this->tenant->id)->pluck('id')->all();
        $attachResponse = $this->actingAs($this->admin)
            ->postJson("/api/v1/campaigns/{$campaignId}/attach-contacts", [
                'contact_ids' => $contacts,
            ]);

        $attachResponse->assertStatus(200);
        $this->assertEquals(2, $attachResponse->json('data.attached'));

        // 4. Start campaign via API
        $startResponse = $this->actingAs($this->admin)
            ->postJson("/api/v1/campaigns/{$campaignId}/start");

        $startResponse->assertStatus(200);
        $this->assertEquals('running', $startResponse->json('data.status'));

        // 5. Get Campaign Stats via API
        $statsResponse = $this->actingAs($this->admin)
            ->getJson("/api/v1/campaigns/{$campaignId}/stats");

        $statsResponse->assertStatus(200);
        $this->assertEquals(2, $statsResponse->json('data.total_contacts'));
    }

    public function test_inbound_call_flow_and_lead_capture(): void
    {
        // 1. Initiate Inbound call
        $initiateResponse = $this->postJson('/api/v1/inbound/initiate', [
            'caller_phone' => '+2348055556666',
            'destination_phone' => '+2348009990000',
            'provider' => 'africas_talking',
            'session_id' => 'sess_inbound_99',
        ]);

        $initiateResponse->assertStatus(201);
        $callId = $initiateResponse->json('call_id');
        $greeting = $initiateResponse->json('greeting');

        // Verify mandatory AI disclosure in inbound greeting
        $this->assertStringContainsString('AI assistant', $greeting);
        $this->assertStringContainsString('stop', $greeting);

        // 2. Caller asks question and requests callback
        $turnResponse = $this->postJson("/api/v1/inbound/calls/{$callId}/turn", [
            'message' => 'What are your clinic hours? Please schedule a callback for Dr. Okon.',
            'turn_number' => 1,
        ]);

        $turnResponse->assertStatus(200);
        $this->assertNotEmpty($turnResponse->json('answer'));

        // 3. Verify Lead was created with callback_requested = true
        $lead = Lead::where('call_id', $callId)->first();
        $this->assertNotNull($lead);
        $this->assertTrue($lead->callback_requested);
        $this->assertEquals('high', $lead->interest_level);
    }
}
