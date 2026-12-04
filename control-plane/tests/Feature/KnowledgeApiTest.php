<?php

namespace Tests\Feature;

use App\Models\Fact;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_knowledge_and_retrieval_api_endpoints(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $tenant = Tenant::where('slug', 'default-campaign')->firstOrFail();
        $admin = User::where('email', 'admin@platform.test')->firstOrFail();

        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'business',
            'name' => 'Zenith Tech Logistics',
            'title_role' => 'Logistics Provider',
            'summary' => 'Express delivery across Nigeria',
            'languages_enabled' => ['en', 'pcm'],
            'status' => 'active',
        ]);

        // 1. Create Knowledge Source via API
        $response = $this->actingAs($admin)
            ->postJson('/api/v1/knowledge/sources', [
                'principal_id' => $principal->id,
                'type' => 'manual_faq',
                'title' => 'Delivery Rates & Timing',
                'raw_content' => 'Same-day delivery in Lagos costs 3500 Naira. Deliveries outside Lagos take 48 to 72 hours.',
            ]);

        $response->assertStatus(201);
        $sourceId = $response->json('data.id');

        // Verify it was created as draft
        $source = KnowledgeSource::find($sourceId);
        $this->assertEquals('draft', $source->status);

        // 2. Approve the source via API
        $approveResponse = $this->actingAs($admin)
            ->postJson("/api/v1/knowledge/sources/{$sourceId}/approve");

        $approveResponse->assertStatus(200);
        $this->assertEquals('approved', $source->fresh()->status);

        // 3. Create and verify a structured Fact via API
        $factResponse = $this->actingAs($admin)
            ->postJson('/api/v1/facts', [
                'principal_id' => $principal->id,
                'key' => 'lagos_same_day_price',
                'value' => '3500 Naira',
                'category' => 'price',
                'verify_immediately' => true,
            ]);

        $factResponse->assertStatus(201);
        $factId = $factResponse->json('data.id');
        $this->assertTrue(Fact::find($factId)->isVerified());

        // 4. Query Retrieval API Endpoint
        $retrieveResponse = $this->postJson('/api/v1/knowledge/retrieve', [
            'principal_id' => $principal->id,
            'query' => 'How much does same-day delivery in Lagos cost?',
            'language' => 'en',
        ]);

        $retrieveResponse->assertStatus(200);
        $retrieveResponse->assertJson([
            'principal_id' => $principal->id,
            'has_results' => true,
        ]);

        $contextString = $retrieveResponse->json('context_string');
        $this->assertStringContainsString('3500 Naira', $contextString);
        $this->assertStringContainsString('VERIFIED APPROVED PASSAGES', $contextString);
    }
}
