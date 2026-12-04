<?php

namespace Tests\Unit;

use App\Models\Campaign;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VoiceProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoiceConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_voice_cloning_is_blocked_without_all_verified_consent_fields(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'demo-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Senator Adebayo',
            'title_role' => 'Senatorial Candidate',
            'summary' => 'Official campaign',
            'languages_enabled' => ['en', 'yo'],
            'status' => 'active',
        ]);

        $voiceProfile = VoiceProfile::create([
            'principal_id' => $principal->id,
            'provider' => 'elevenlabs',
            'sample_files' => ['samples/audio1.mp3'],
            'consent_document_path' => 'consents/adebayo_consent.pdf',
            'consent_signed_by' => 'Senator Adebayo',
            'consent_signed_at' => now(),
            'status' => 'pending_verification', // Not yet verified by compliance officer
        ]);

        // Cloning MUST be blocked while pending verification
        $this->assertFalse($voiceProfile->hasValidConsent());
        $this->assertFalse($voiceProfile->canClone());

        // Now verifier verifies
        $officer = User::create([
            'name' => 'Compliance Verifier',
            'email' => 'verifier@test.com',
            'password' => bcrypt('secret'),
        ]);

        $voiceProfile->update([
            'consent_verified_by' => $officer->id,
            'consent_verified_at' => now(),
            'status' => 'verified',
        ]);

        $this->assertTrue($voiceProfile->fresh()->hasValidConsent());
        $this->assertTrue($voiceProfile->fresh()->canClone());
    }

    public function test_revoking_consent_immediately_disables_voice_and_pauses_campaigns(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'demo-tenant-2']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'business',
            'name' => 'Apex Healthcare',
            'title_role' => 'Medical Director',
            'summary' => 'Healthcare clinic',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $officer = User::create([
            'name' => 'Compliance Verifier',
            'email' => 'verifier2@test.com',
            'password' => bcrypt('secret'),
        ]);

        $voiceProfile = VoiceProfile::create([
            'principal_id' => $principal->id,
            'provider' => 'elevenlabs',
            'provider_voice_id' => 'v_12345',
            'sample_files' => ['samples/audio.mp3'],
            'consent_document_path' => 'consents/clinic_consent.pdf',
            'consent_signed_by' => 'Dr. Okon',
            'consent_signed_at' => now(),
            'consent_verified_by' => $officer->id,
            'consent_verified_at' => now(),
            'status' => 'cloned',
        ]);

        $campaign = Campaign::create([
            'principal_id' => $principal->id,
            'name' => 'Clinic Outreach',
            'objective' => 'Appointment reminders',
            'language' => 'en',
            'script_opening' => 'Hello this is an AI assistant calling on behalf of Apex Healthcare.',
            'call_to_action' => 'Confirm your visit.',
            'calling_window' => ['timezone' => 'Africa/Lagos', 'start_time' => '08:00', 'end_time' => '17:00'],
            'retry_policy' => ['max_attempts' => 2],
            'compliance_flags' => ['ndpa_basis' => 'consent'],
            'status' => 'running',
        ]);

        $this->assertEquals('running', $campaign->status);

        // Revoke consent
        $voiceProfile->revokeConsent('Principal requested revocation');

        $this->assertEquals('revoked', $voiceProfile->fresh()->status);
        $this->assertFalse($voiceProfile->fresh()->hasValidConsent());
        $this->assertEquals('paused', $campaign->fresh()->status);
    }
}
