<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\CallTurn;
use App\Models\Escalation;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\UnansweredQuestion;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LiveMonitorAndCallReviewApiTest extends TestCase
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
            'name' => 'Zenith Tech',
            'title_role' => 'Logistics Provider',
            'summary' => 'Tech-enabled parcel delivery',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);
    }

    public function test_live_monitor_active_calls_and_supervisor_takeover(): void
    {
        Event::fake();

        // Create an in-progress call
        $call = Call::create([
            'principal_id' => $this->principal->id,
            'direction' => 'inbound',
            'caller_phone' => '+2348011112222',
            'callee_phone' => '+2348000000000',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        // 1. Fetch active calls via API
        $response = $this->actingAs($this->admin)
            ->getJson('/api/v1/monitor/active-calls');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('count'));
        $this->assertEquals($call->id, $response->json('data.0.id'));

        // 2. Supervisor Takeover via API
        $takeoverResponse = $this->actingAs($this->admin)
            ->postJson("/api/v1/monitor/calls/{$call->id}/takeover");

        $takeoverResponse->assertStatus(200);
        $this->assertEquals('supervisor_takeover', $call->fresh()->outcome);
    }

    public function test_call_review_and_dashboard_metrics_api(): void
    {
        $source = KnowledgeSource::create([
            'principal_id' => $this->principal->id,
            'type' => 'document',
            'title' => 'Pricing Guide',
            'raw_content' => 'Standard delivery fee is 2500 Naira.',
            'status' => 'approved',
            'version' => 1,
        ]);

        $chunk = KnowledgeChunk::create([
            'source_id' => $source->id,
            'principal_id' => $this->principal->id,
            'content' => 'Standard delivery fee is 2500 Naira.',
            'language' => 'en',
        ]);

        $call = Call::create([
            'principal_id' => $this->principal->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => '+2348022223333',
            'status' => 'completed',
            'duration' => 90,
            'sentiment' => 'positive',
        ]);

        CallTurn::create([
            'call_id' => $call->id,
            'turn_number' => 1,
            'speaker' => 'agent',
            'text' => 'Standard delivery fee is 2500 Naira.',
            'retrieved_chunk_ids' => ["chunk:{$chunk->id}"],
        ]);

        // 1. Fetch Calls Review Index
        $indexResponse = $this->actingAs($this->admin)
            ->getJson('/api/v1/calls/review');

        $indexResponse->assertStatus(200);
        $this->assertNotEmpty($indexResponse->json('data'));

        // 2. Fetch Call Audit Detail
        $detailResponse = $this->actingAs($this->admin)
            ->getJson("/api/v1/calls/review/{$call->id}");

        $detailResponse->assertStatus(200);
        $this->assertEquals($call->id, $detailResponse->json('data.call_id'));
        $this->assertEquals('Pricing Guide', $detailResponse->json('data.turns.0.citations.0.source_title'));

        // 3. Fetch Dashboard Metrics
        $metricsResponse = $this->actingAs($this->admin)
            ->getJson('/api/v1/dashboard/metrics');

        $metricsResponse->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $metricsResponse->json('data.summary.total_calls'));
    }

    public function test_escalation_and_unanswered_questions_api(): void
    {
        $call = Call::create([
            'principal_id' => $this->principal->id,
            'direction' => 'inbound',
            'caller_phone' => '+2348033334444',
            'callee_phone' => '+2348000000000',
            'status' => 'completed',
        ]);

        $escalation = Escalation::create([
            'call_id' => $call->id,
            'reason' => 'Customer requested supervisor review regarding damaged goods',
        ]);

        $question = UnansweredQuestion::create([
            'principal_id' => $this->principal->id,
            'question' => 'Do you provide insurance on international cargo?',
            'status' => 'pending',
        ]);

        // 1. Fetch Escalations
        $escList = $this->actingAs($this->admin)
            ->getJson('/api/v1/escalations');
        $escList->assertStatus(200);
        $this->assertNotEmpty($escList->json('data'));

        // 2. Resolve Escalation
        $resolveResponse = $this->actingAs($this->admin)
            ->postJson("/api/v1/escalations/{$escalation->id}/resolve", [
                'notes' => 'Claim refunded and customer satisfied.',
            ]);
        $resolveResponse->assertStatus(200);
        $this->assertNotNull($escalation->fresh()->resolved_at);

        // 3. Triage Unanswered Question
        $triageResponse = $this->actingAs($this->admin)
            ->postJson("/api/v1/unanswered-questions/{$question->id}/triage", [
                'status' => 'addressed',
                'admin_notes' => 'Added cargo insurance FAQ to knowledge base.',
            ]);
        $triageResponse->assertStatus(200);
        $this->assertEquals('addressed', $question->fresh()->status);
    }
}
