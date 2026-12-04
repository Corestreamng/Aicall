<?php

namespace Tests\Feature;

use App\Models\ComplianceAuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_settings_page_loads_successfully(): void
    {
        $response = $this->get('/settings');

        $response->assertStatus(200);
        $response->assertSee('System Settings');
        $response->assertSee('Telephony');
        $response->assertSee('Voice Engine');
        $response->assertSee('AI Model');
        $response->assertSee('/api/v1/telephony/africastalking/voice');
    }

    public function test_settings_can_be_updated_and_logged(): void
    {
        $user = User::first() ?? User::factory()->create();

        $response = $this->actingAs($user)->post('/settings', [
            'settings' => [
                'platform_name' => 'CivicVoice Federal Outpost',
                'auto_dnc_on_verbal_optout' => '1',
                'llm_api_key' => 'sk-live-test',
                'ndpa_audio_retention_days' => '60',
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('CivicVoice Federal Outpost', SystemSetting::get('platform_name'));
        $this->assertTrue(SystemSetting::get('auto_dnc_on_verbal_optout'));
        $this->assertEquals('sk-live-test', SystemSetting::get('llm_api_key'));
        $this->assertEquals(60, SystemSetting::get('ndpa_audio_retention_days'));

        // Assert compliance audit log was written
        $this->assertDatabaseHas('compliance_audit_logs', [
            'action' => 'system_settings_updated',
        ]);
    }
}
