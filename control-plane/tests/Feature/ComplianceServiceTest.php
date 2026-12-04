<?php

namespace Tests\Feature;

use App\Console\Commands\PurgeRecordingsCommand;
use App\Models\Call;
use App\Models\CallTurn;
use App\Models\Campaign;
use App\Models\ComplianceAuditLog;
use App\Models\Contact;
use App\Models\DncList;
use App\Models\Lead;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VoiceProfile;
use App\Services\Compliance\ComplianceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ComplianceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Principal $principal;
    protected User $user;
    protected ComplianceService $complianceService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'African Democracy & Trade Institute',
            'slug' => 'adti-'.uniqid(),
            'status' => 'active',
        ]);

        $this->principal = Principal::create([
            'tenant_id' => $this->tenant->id,
            'type' => 'politician',
            'name' => 'Governor Kayode Bello',
            'title_role' => 'Gubernatorial Candidate',
            'summary' => 'Focused on infrastructure, education, and digital economy.',
            'tone_style' => 'Empathetic and statespersonlike',
            'languages_enabled' => ['en', 'yo'],
            'status' => 'active',
        ]);

        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $this->complianceService = new ComplianceService();
    }

    public function test_ndpa_dsar_export_returns_complete_profile_and_history(): void
    {
        $phone = '+2348031234567';

        $contact = Contact::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Chidi Okonkwo',
            'phone' => $phone,
            'preferred_language' => 'en',
            'state' => 'Lagos',
            'lawful_basis' => 'consent',
            'consent_status' => 'granted',
        ]);

        $call = Call::create([
            'principal_id' => $this->principal->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => $phone,
            'status' => 'completed',
            'duration' => 125,
            'transcript' => 'Agent: Hello, this is an AI calling on behalf of Governor Kayode Bello.',
            'summary' => 'Discussion on state healthcare policies.',
            'sentiment' => 'positive',
            'outcome' => 'callback_requested',
        ]);

        CallTurn::create([
            'call_id' => $call->id,
            'turn_number' => 1,
            'speaker' => 'agent',
            'text' => 'Hello, this is an AI calling on behalf of Governor Kayode Bello.',
        ]);

        Lead::create([
            'call_id' => $call->id,
            'contact_id' => $contact->id,
            'interest_level' => 'high',
            'callback_requested' => true,
            'notes' => 'Interested in community townhall schedule',
        ]);

        $response = $this->complianceService->exportDsar($this->tenant->id, $phone, $this->user->id);

        $this->assertStringContainsString('Nigeria Data Protection Act 2023', $response['ndpa_notice']);
        $this->assertEquals($phone, $response['phone']);
        $this->assertEquals('consent', $response['lawful_basis']);
        $this->assertEquals('Chidi Okonkwo', $response['contact_profile']['name']);
        $this->assertCount(1, $response['calls_history']);
        $this->assertEquals(125, $response['calls_history'][0]['duration_seconds']);
        $this->assertEquals('high', $response['calls_history'][0]['lead']['interest_level']);

        // Verify zero-PII audit log was created with SHA-256 hash
        $this->assertDatabaseHas('compliance_audit_logs', [
            'tenant_id' => $this->tenant->id,
            'action' => 'dsar_export',
            'subject_identifier_hash' => hash('sha256', $phone),
        ]);
    }

    public function test_ndpa_right_to_erasure_deletes_contact_anonymizes_calls_and_enforces_dnc(): void
    {
        $phone = '+2348099887766';

        $contact = Contact::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Amina Sani',
            'phone' => $phone,
            'preferred_language' => 'ha',
            'lawful_basis' => 'consent',
            'consent_status' => 'granted',
        ]);

        $call = Call::create([
            'principal_id' => $this->principal->id,
            'contact_id' => $contact->id,
            'direction' => 'inbound',
            'caller_phone' => $phone,
            'callee_phone' => '+2348000000000',
            'status' => 'completed',
            'recording_path' => 'recordings/call_123.wav',
            'transcript' => 'Amina: Please remove me from your records.',
            'summary' => 'Caller requested complete data removal.',
        ]);

        CallTurn::create([
            'call_id' => $call->id,
            'turn_number' => 1,
            'speaker' => 'caller',
            'text' => 'Please remove me from your records.',
        ]);

        $result = $this->complianceService->deleteDsar($this->tenant->id, $phone, 'NDPA Section 34 Right to Erasure', $this->user->id);

        $this->assertEquals('completed', $result['status']);
        $this->assertEquals(1, $result['calls_anonymized']);
        $this->assertTrue($result['dnc_registered']);

        // Assert Contact was purged from contacts table
        $this->assertDatabaseMissing('contacts', [
            'phone' => $phone,
            'tenant_id' => $this->tenant->id,
        ]);

        // Assert Call was scrubbed and anonymized
        $refreshedCall = Call::find($call->id);
        $this->assertEquals('[REDACTED_NDPA_ERASURE]', $refreshedCall->caller_phone);
        $this->assertEquals('[TRANSCRIPT REDACTED UNDER NDPA 2023 ERASURE REQUEST]', $refreshedCall->transcript);
        $this->assertNull($refreshedCall->recording_path);
        $this->assertNull($refreshedCall->contact_id);

        // Assert turns were sanitized
        $this->assertEquals(
            '[TEXT REDACTED UNDER NDPA 2023 ERASURE REQUEST]',
            $refreshedCall->turns()->first()->text
        );

        // Assert number is registered on DNC so they are never contacted again
        $this->assertDatabaseHas('dnc_list', [
            'tenant_id' => $this->tenant->id,
            'phone' => $phone,
            'reason' => 'ndpa_erasure_request',
        ]);

        // Assert audit trail was recorded without storing plaintext phone
        $this->assertDatabaseHas('compliance_audit_logs', [
            'tenant_id' => $this->tenant->id,
            'action' => 'dsar_erasure',
            'subject_identifier_hash' => hash('sha256', $phone),
        ]);
    }

    public function test_recording_retention_purger_removes_expired_audio(): void
    {
        // Call older than 90 days (100 days ago)
        $oldCall = Call::create([
            'principal_id' => $this->principal->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => '+2348011112233',
            'status' => 'completed',
            'ended_at' => Carbon::now()->subDays(100),
            'recording_path' => 'recordings/old_call.wav',
        ]);

        // Call within retention window (10 days ago)
        $recentCall = Call::create([
            'principal_id' => $this->principal->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => '+2348022223344',
            'status' => 'completed',
            'ended_at' => Carbon::now()->subDays(10),
            'recording_path' => 'recordings/recent_call.wav',
        ]);

        $purgedCount = $this->complianceService->purgeExpiredRecordings(90, $this->tenant->id);

        $this->assertEquals(1, $purgedCount);
        $this->assertNull($oldCall->fresh()->recording_path);
        $this->assertEquals('recordings/recent_call.wav', $recentCall->fresh()->recording_path);
    }

    public function test_artisan_purge_recordings_command(): void
    {
        Call::create([
            'principal_id' => $this->principal->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => '+2348011112233',
            'status' => 'completed',
            'ended_at' => Carbon::now()->subDays(120),
            'recording_path' => 'recordings/expired.wav',
        ]);

        $this->artisan('compliance:purge-recordings --days=90')
            ->expectsOutputToContain('Purge completed successfully')
            ->assertSuccessful();
    }

    public function test_inec_compliance_enforcer_validates_politician_campaign_window(): void
    {
        $campaign = Campaign::create([
            'principal_id' => $this->principal->id,
            'name' => 'Lagos West Voter Education',
            'objective' => 'Share manifesto on digital governance',
            'language' => 'en',
            'script_opening' => 'Hello, this is an AI assistant calling on behalf of Governor Kayode Bello. Say stop to opt out.',
            'call_to_action' => 'Visit website for full manifesto',
            'calling_window' => [
                'timezone' => 'Africa/Lagos',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'days' => [1, 2, 3, 4, 5, 6],
            ],
            'retry_policy' => [
                'max_attempts' => 3,
                'retry_interval_minutes' => 120,
            ],
            'compliance_flags' => [
                'inec_campaign_period_acknowledged' => true,
                'inec_compliance_officer' => 'Barrister Folake Adeleke (SAN)',
                'inec_period_start' => Carbon::now('Africa/Lagos')->subDays(5)->toDateString(),
                'inec_period_end' => Carbon::now('Africa/Lagos')->addDays(30)->toDateString(),
            ],
            'status' => 'draft',
        ]);

        // Valid campaign window should pass without exception
        $this->complianceService->verifyInecCompliance($campaign);
        $this->assertTrue(true);

        // Missing acknowledgement should throw
        $campaign->compliance_flags = [
            'inec_campaign_period_acknowledged' => false,
        ];
        $campaign->save();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('INEC Compliance BLOCKED: Campaign for politician');
        $this->complianceService->verifyInecCompliance($campaign);
    }

    public function test_inec_compliance_blocks_campaign_outside_electioneering_window(): void
    {
        $campaign = Campaign::create([
            'principal_id' => $this->principal->id,
            'name' => 'Premature Campaign',
            'objective' => 'Early rally calls',
            'language' => 'en',
            'script_opening' => 'Hello, this is an AI assistant calling on behalf of Governor Kayode Bello. Say stop to opt out.',
            'call_to_action' => 'Support us',
            'calling_window' => [
                'timezone' => 'Africa/Lagos',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'days' => [1, 2, 3, 4, 5, 6],
            ],
            'retry_policy' => [
                'max_attempts' => 3,
                'retry_interval_minutes' => 120,
            ],
            'compliance_flags' => [
                'inec_campaign_period_acknowledged' => true,
                'inec_compliance_officer' => 'Barrister Folake Adeleke',
                'inec_period_start' => Carbon::now('Africa/Lagos')->addDays(10)->toDateString(), // in the future
                'inec_period_end' => Carbon::now('Africa/Lagos')->addDays(40)->toDateString(),
            ],
            'status' => 'draft',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('outside permitted INEC electioneering window');
        $this->complianceService->verifyInecCompliance($campaign);
    }

    public function test_voice_provenance_watermark_generation(): void
    {
        $watermark = $this->complianceService->generateVoiceWatermark(
            callId: 101,
            turnNumber: 3,
            voiceProfileId: 42,
            salt: 'session-salt-987'
        );

        $this->assertNotEmpty($watermark['watermark_id']);
        $this->assertNotEmpty($watermark['watermark_signature']);
        $this->assertEquals(64, strlen($watermark['watermark_signature'])); // SHA-256 hex length
    }

    public function test_voice_runtime_signed_request_middleware(): void
    {
        $secret = 'test-voice-secret';
        config(['compliance.voice_service_secret' => $secret]);

        $payload = json_encode([
            'principal_id' => $this->principal->id,
            'message' => 'What is the vision for healthcare?',
        ]);

        $timestamp = time();
        $validSignature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        // 1. Valid signature succeeds
        $response = $this->postJson('/api/v1/voice-runtime/chat/turn', json_decode($payload, true), [
            'X-Voice-Signature' => $validSignature,
            'X-Voice-Timestamp' => (string) $timestamp,
        ]);
        $response->assertStatus(200);

        // 2. Tampered signature fails with 401
        $tamperedResponse = $this->postJson('/api/v1/voice-runtime/chat/turn', json_decode($payload, true), [
            'X-Voice-Signature' => 'invalid-tampered-signature-000000000000',
            'X-Voice-Timestamp' => (string) $timestamp,
        ]);
        $tamperedResponse->assertStatus(401);
        $tamperedResponse->assertJsonFragment(['error' => 'Invalid voice runtime cryptographic signature']);

        // 3. Expired timestamp (>300 seconds) fails with 401
        $oldTimestamp = $timestamp - 500;
        $oldSignature = hash_hmac('sha256', "{$oldTimestamp}.{$payload}", $secret);

        $expiredResponse = $this->postJson('/api/v1/voice-runtime/chat/turn', json_decode($payload, true), [
            'X-Voice-Signature' => $oldSignature,
            'X-Voice-Timestamp' => (string) $oldTimestamp,
        ]);
        $expiredResponse->assertStatus(401);
    }

    public function test_dsar_api_endpoints(): void
    {
        $phone = '+2348077665544';

        Contact::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Femi Otedola',
            'phone' => $phone,
            'lawful_basis' => 'consent',
            'consent_status' => 'granted',
        ]);

        // Test Export endpoint
        $exportResponse = $this->postJson('/api/v1/compliance/dsar/export', [
            'tenant_id' => $this->tenant->id,
            'phone' => $phone,
        ]);
        $exportResponse->assertStatus(200);
        $exportResponse->assertJsonFragment(['phone' => $phone]);

        // Test Delete endpoint
        $deleteResponse = $this->postJson('/api/v1/compliance/dsar/delete', [
            'tenant_id' => $this->tenant->id,
            'phone' => $phone,
            'reason' => 'User requested via phone callback',
        ]);
        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJsonFragment(['status' => 'completed']);

        // Test Audit logs endpoint
        $logsResponse = $this->getJson("/api/v1/compliance/audit-logs?tenant_id={$this->tenant->id}");
        $logsResponse->assertStatus(200);
        $logsResponse->assertJsonStructure(['data']);
    }
}
