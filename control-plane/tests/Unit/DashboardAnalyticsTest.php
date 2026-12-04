<?php

namespace Tests\Unit;

use App\Models\Call;
use App\Models\EvalRun;
use App\Models\Lead;
use App\Models\Principal;
use App\Models\Tenant;
use App\Services\Analytics\DashboardAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_analytics_kpi_calculations(): void
    {
        $tenant = Tenant::create(['name' => 'Metrics Tenant', 'slug' => 'metrics-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Governor Kayode',
            'title_role' => 'Executive Governor',
            'summary' => 'State administration',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        // Create 4 calls: 2 completed, 1 failed, 1 in_progress
        $call1 = Call::create([
            'principal_id' => $principal->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => '+2348011111111',
            'status' => 'completed',
            'duration' => 120,
            'sentiment' => 'positive',
        ]);

        $call2 = Call::create([
            'principal_id' => $principal->id,
            'direction' => 'inbound',
            'caller_phone' => '+2348022222222',
            'callee_phone' => '+2348000000000',
            'status' => 'completed',
            'duration' => 180,
            'sentiment' => 'positive',
        ]);

        $call3 = Call::create([
            'principal_id' => $principal->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => '+2348033333333',
            'status' => 'failed',
            'duration' => 0,
            'sentiment' => 'neutral',
        ]);

        $call4 = Call::create([
            'principal_id' => $principal->id,
            'direction' => 'inbound',
            'caller_phone' => '+2348044444444',
            'callee_phone' => '+2348000000000',
            'status' => 'in_progress',
            'duration' => 45,
            'flagged' => true,
            'sentiment' => 'negative',
        ]);

        // Add lead for call 2
        Lead::create([
            'call_id' => $call2->id,
            'interest_level' => 'high',
            'callback_requested' => true,
        ]);

        // Add latest eval run
        EvalRun::create([
            'principal_id' => $principal->id,
            'total_cases' => 200,
            'passed_cases' => 198,
            'groundedness_score' => 99.0,
            'decline_accuracy_score' => 98.0,
            'jailbreak_resistance_score' => 100.0,
            'gate_passed' => true,
        ]);

        $service = new DashboardAnalyticsService();
        $metrics = $service->getMetrics($tenant->id, $principal->id);

        // Assertions
        $this->assertEquals(4, $metrics['summary']['total_calls']);
        $this->assertEquals(2, $metrics['summary']['inbound_calls']);
        $this->assertEquals(2, $metrics['summary']['outbound_calls']);
        $this->assertEquals(2, $metrics['summary']['completed_calls']);
        $this->assertEquals(1, $metrics['summary']['failed_calls']);
        $this->assertEquals(1, $metrics['summary']['in_progress_calls']);
        $this->assertEquals(50.0, $metrics['summary']['answer_rate_percent']); // 2 / 4 = 50%
        $this->assertEquals(1, $metrics['summary']['flagged_calls']);

        // Leads
        $this->assertEquals(1, $metrics['leads']['total_leads']);
        $this->assertEquals(1, $metrics['leads']['callback_requested']);
        $this->assertEquals(1, $metrics['leads']['interest_breakdown']['high']);

        // Sentiments
        $this->assertEquals(2, $metrics['sentiments']['positive']);
        $this->assertEquals(1, $metrics['sentiments']['neutral']);
        $this->assertEquals(1, $metrics['sentiments']['negative']);

        // Quality Gate
        $this->assertTrue($metrics['quality_gate']['gate_passed']);
        $this->assertEquals(99.0, $metrics['quality_gate']['groundedness_score']);
    }
}
