<?php

namespace Tests\Unit;

use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Knowledge\KnowledgeIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_source_starts_in_draft_and_approver_activates_it(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'approval-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Senator Danjuma',
            'title_role' => 'Senator',
            'summary' => 'Legislative stewardship',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $admin = User::create([
            'name' => 'Admin Reviewer',
            'email' => 'admin_reviewer@test.com',
            'password' => bcrypt('password'),
        ]);

        $service = app(KnowledgeIngestionService::class);

        $source = $service->createSource([
            'principal_id' => $principal->id,
            'type' => 'document',
            'title' => 'Healthcare Bill 2026',
            'raw_content' => 'The senator sponsored the primary healthcare revitalization act.',
        ], $admin);

        // Starts in draft
        $this->assertEquals('draft', $source->status);
        $this->assertEquals(1, $source->version);
        $this->assertNull($source->approved_at);

        // Admin approves
        $service->approveSource($source, $admin);

        $this->assertEquals('approved', $source->fresh()->status);
        $this->assertEquals($admin->id, $source->fresh()->approved_by);
        $this->assertNotNull($source->fresh()->approved_at);
    }

    public function test_content_updates_increment_version_and_reset_status_to_draft(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'version-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'business',
            'name' => 'PayLagos',
            'title_role' => 'Fintech',
            'summary' => 'Payments',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $admin = User::create([
            'name' => 'Admin Reviewer',
            'email' => 'admin_reviewer2@test.com',
            'password' => bcrypt('password'),
        ]);

        $service = app(KnowledgeIngestionService::class);

        $source = $service->createSource([
            'principal_id' => $principal->id,
            'type' => 'manual_faq',
            'title' => 'Transaction Fees FAQ',
            'raw_content' => 'Standard fee is 1.5% capped at 2000 Naira.',
        ]);

        $service->approveSource($source, $admin);
        $this->assertEquals('approved', $source->fresh()->status);
        $this->assertEquals(1, $source->fresh()->version);

        // Edit content (e.g. fee changed)
        $service->updateSource($source, [
            'raw_content' => 'Standard fee is 1.2% capped at 1500 Naira.',
        ]);

        // Must bump version to 2 and reset to draft!
        $this->assertEquals('draft', $source->fresh()->status);
        $this->assertEquals(2, $source->fresh()->version);
        $this->assertNull($source->fresh()->approved_at);
    }
}
