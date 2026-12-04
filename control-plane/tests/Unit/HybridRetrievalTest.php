<?php

namespace Tests\Unit;

use App\Models\Fact;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Knowledge\KnowledgeIngestionService;
use App\Services\Knowledge\RetrievalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HybridRetrievalTest extends TestCase
{
    use RefreshDatabase;

    public function test_retrieval_only_returns_approved_sources_and_verified_facts(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'retrieval-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Governor Kayode',
            'title_role' => 'Executive Governor',
            'summary' => 'State administration',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $admin = User::create([
            'name' => 'Admin Reviewer',
            'email' => 'admin_retrieval@test.com',
            'password' => bcrypt('password'),
        ]);

        $ingestionService = app(KnowledgeIngestionService::class);
        $retrievalService = app(RetrievalService::class);

        // 1. Unapproved Draft Source
        $draftSource = $ingestionService->createSource([
            'principal_id' => $principal->id,
            'type' => 'document',
            'title' => 'Draft Unconfirmed Policy',
            'raw_content' => 'Secret project Alpha will build a monorail to the airport.',
        ]);

        // 2. Approved Source
        $approvedSource = $ingestionService->createSource([
            'principal_id' => $principal->id,
            'type' => 'document',
            'title' => 'Official Road Infrastructure Plan',
            'raw_content' => 'The state government will rehabilitate 500 kilometers of feeder roads in rural wards.',
        ]);
        $ingestionService->approveSource($approvedSource, $admin);

        // 3. Facts: One verified, one unverified
        $verifiedFact = Fact::create([
            'principal_id' => $principal->id,
            'key' => 'feeder_roads_target',
            'value' => '500 kilometers',
            'category' => 'manifesto',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $unverifiedFact = Fact::create([
            'principal_id' => $principal->id,
            'key' => 'unverified_promise',
            'value' => 'Free electricity for all citizens by 2027',
            'category' => 'manifesto',
            'verified_by' => null,
            'verified_at' => null,
        ]);

        // Query for roads
        $result = $retrievalService->search(
            principalId: $principal->id,
            query: 'How many kilometers of roads will be built?'
        );

        $this->assertTrue($result->hasResults());

        // Check passages: approved source content is present
        $this->assertCount(1, $result->passages);
        $this->assertStringContainsString('500 kilometers of feeder roads', $result->passages[0]['content']);

        // Check facts: verified fact is present, unverified fact is EXCLUDED
        $factKeys = array_column($result->facts, 'key');
        $this->assertContains('feeder_roads_target', $factKeys);
        $this->assertNotContains('unverified_promise', $factKeys);

        // Query for secret monorail (which only exists in draft source)
        $draftQueryResult = $retrievalService->search(
            principalId: $principal->id,
            query: 'monorail to the airport'
        );

        // Must NOT return the draft source!
        $draftPassages = array_filter(
            $draftQueryResult->passages,
            fn($p) => str_contains($p['content'], 'monorail')
        );
        $this->assertEmpty($draftPassages);
    }
}
