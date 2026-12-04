<?php

namespace Tests\Feature;

use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPortalWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_landing_page_renders_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('CivicVoice');
        $response->assertSee('Governor Kayode');
        $response->assertSee('Operations Center');
    }

    public function test_dashboard_screen_renders_successfully(): void
    {
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Governor Kayode');
        $response->assertSee('Quality Gate');
        $response->assertSee('Citizen Inquiries Handled');
    }

    public function test_principals_screen_renders_successfully(): void
    {
        $response = $this->get('/principals');
        $response->assertStatus(200);
        $response->assertSee('Principals');
        $response->assertSee('Voice Mandates');
        $response->assertSee('Voice Consent Verification');
    }

    public function test_knowledge_screen_renders_successfully(): void
    {
        $response = $this->get('/knowledge');
        $response->assertStatus(200);
        $response->assertSee('Knowledge Base');
        $response->assertSee('Facts');
        $response->assertSee('Forbidden Topics');
    }

    public function test_campaigns_screen_renders_successfully(): void
    {
        $response = $this->get('/campaigns');
        $response->assertStatus(200);
        $response->assertSee('Outreach Campaigns');
        $response->assertSee('Mandatory AI Disclosure');
    }

    public function test_calls_screen_renders_successfully(): void
    {
        $response = $this->get('/calls');
        $response->assertStatus(200);
        $response->assertSee('Call Records');
        $response->assertSee('Quality Audit');
    }

    public function test_contacts_screen_renders_successfully(): void
    {
        $response = $this->get('/contacts');
        $response->assertStatus(200);
        $response->assertSee('Citizen Directory');
        $response->assertSee('Do-Not-Call');
        $response->assertSee('NDPA Lawful Basis');
    }

    public function test_escalations_screen_renders_successfully(): void
    {
        $response = $this->get('/escalations');
        $response->assertStatus(200);
        $response->assertSee('Inquiries');
        $response->assertSee('Triage');
    }

    public function test_compliance_screen_renders_successfully(): void
    {
        $response = $this->get('/compliance');
        $response->assertStatus(200);
        $response->assertSee('Regulatory Compliance');
        $response->assertSee('NDPA DSAR Data Export');
        $response->assertSee('Right to Erasure');
    }
}
