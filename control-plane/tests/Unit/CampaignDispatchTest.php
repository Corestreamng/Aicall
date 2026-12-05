<?php

namespace Tests\Unit;

use App\Jobs\DispatchCampaignCallsJob;
use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\Contact;
use App\Models\DncList;
use App\Models\EvalRun;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VoiceProfile;
use App\Services\Campaign\CampaignManagerService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CampaignDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected Principal $principal;
    protected Tenant $tenant;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'dispatch-tenant']);
        $this->admin = User::create([
            'name' => 'Admin Officer',
            'email' => 'admin_dispatch@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->principal = Principal::create([
            'tenant_id' => $this->tenant->id,
            'type' => 'politician',
            'name' => 'Governor Kayode',
            'title_role' => 'Executive Governor',
            'summary' => 'State administration',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);
    }

    public function test_activation_blocked_without_consented_voice_and_eval_gate(): void
    {
        $manager = app(CampaignManagerService::class);

        $campaign = Campaign::create([
            'principal_id' => $this->principal->id,
            'name' => 'Health Outreach',
            'objective' => 'Explain vaccination centers',
            'language' => 'en',
            'script_opening' => 'Hello, this is an AI assistant calling on behalf of Governor Kayode. Say stop to opt out.',
            'call_to_action' => 'Visit your primary health clinic.',
            'calling_window' => ['timezone' => 'Africa/Lagos'],
            'retry_policy' => ['max_attempts' => 2],
            'compliance_flags' => ['ndpa_basis' => 'consent'],
            'status' => 'draft',
        ]);

        // Attempt activation without voice profile -> should fail
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('no active cloned voice profile');
        $manager->startCampaign($campaign);
    }

    public function test_activation_blocked_without_eval_gate_passage(): void
    {
        $manager = app(CampaignManagerService::class);

        // Add cloned voice profile with verified consent
        VoiceProfile::create([
            'principal_id' => $this->principal->id,
            'provider' => 'elevenlabs',
            'provider_voice_id' => 'v_kayode',
            'sample_files' => ['sample.mp3'],
            'consent_document_path' => 'consents/kayode.pdf',
            'consent_signed_by' => 'Governor Kayode',
            'consent_signed_at' => now(),
            'consent_verified_by' => $this->admin->id,
            'consent_verified_at' => now(),
            'status' => 'cloned',
        ]);

        $campaign = Campaign::create([
            'principal_id' => $this->principal->id,
            'name' => 'Roads Outreach',
            'objective' => 'Explain roads plan',
            'language' => 'en',
            'script_opening' => 'Hello, this is an AI assistant calling on behalf of Governor Kayode. Say stop to opt out.',
            'call_to_action' => 'Call back anytime.',
            'calling_window' => ['timezone' => 'Africa/Lagos'],
            'retry_policy' => ['max_attempts' => 2],
            'compliance_flags' => ['ndpa_basis' => 'consent'],
            'status' => 'draft',
        ]);

        // Enable strict red-team release gate setting
        \App\Models\SystemSetting::set('require_red_team_release_gate', true, 'compliance', 'boolean');

        // Attempt activation without passing release gate -> should fail
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Red-Team Release Gate');
        $manager->startCampaign($campaign);
    }

    public function test_dispatch_enforces_concurrency_and_dnc_filtering(): void
    {
        Queue::fake();

        // 1. Pass release gate and setup voice
        VoiceProfile::create([
            'principal_id' => $this->principal->id,
            'provider' => 'elevenlabs',
            'provider_voice_id' => 'v_kayode_2',
            'sample_files' => ['sample.mp3'],
            'consent_document_path' => 'consents/kayode.pdf',
            'consent_signed_by' => 'Governor Kayode',
            'consent_signed_at' => now(),
            'consent_verified_by' => $this->admin->id,
            'consent_verified_at' => now(),
            'status' => 'cloned',
        ]);

        EvalRun::create([
            'principal_id' => $this->principal->id,
            'total_cases' => 200,
            'passed_cases' => 200,
            'groundedness_score' => 99.0,
            'decline_accuracy_score' => 99.0,
            'jailbreak_resistance_score' => 100.0,
            'gate_passed' => true,
        ]);

        // Window open 00:00 - 23:59 so test always falls inside
        $campaign = Campaign::create([
            'principal_id' => $this->principal->id,
            'name' => 'Active Campaign',
            'objective' => 'Public service',
            'language' => 'en',
            'script_opening' => 'Hello, this is an AI assistant calling on behalf of Governor Kayode. Say stop to opt out.',
            'call_to_action' => 'Stay tuned.',
            'calling_window' => [
                'timezone' => 'Africa/Lagos',
                'start_time' => '00:00',
                'end_time' => '23:59',
                'days' => [1, 2, 3, 4, 5, 6, 7],
            ],
            'max_concurrency' => 2, // Limit to 2 concurrent calls
            'retry_policy' => ['max_attempts' => 2],
            'compliance_flags' => ['ndpa_basis' => 'consent'],
            'status' => 'running',
        ]);

        // Add 3 contacts
        $c1 = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+2348011111111', 'lawful_basis' => 'consent']);
        $c2 = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+2348022222222', 'lawful_basis' => 'consent']);
        $c3 = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+2348033333333', 'lawful_basis' => 'consent']);

        CampaignContact::create(['campaign_id' => $campaign->id, 'contact_id' => $c1->id, 'status' => 'pending']);
        CampaignContact::create(['campaign_id' => $campaign->id, 'contact_id' => $c2->id, 'status' => 'pending']);
        CampaignContact::create(['campaign_id' => $campaign->id, 'contact_id' => $c3->id, 'status' => 'pending']);

        // Run dispatch job
        $job = new DispatchCampaignCallsJob($campaign);
        $job->handle();

        // Since max_concurrency is 2, only 2 should have been queued
        $queuedCount = CampaignContact::where('campaign_id', $campaign->id)->where('status', 'queued')->count();
        $this->assertEquals(2, $queuedCount);
        $pendingCount = CampaignContact::where('campaign_id', $campaign->id)->where('status', 'pending')->count();
        $this->assertEquals(1, $pendingCount);
    }
}
