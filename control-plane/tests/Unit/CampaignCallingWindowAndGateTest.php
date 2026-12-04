<?php

namespace Tests\Unit;

use App\Models\Campaign;
use App\Models\EvalRun;
use App\Models\Principal;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignCallingWindowAndGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_respects_calling_window_hours_and_days(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'calling-window-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Hon. Ibrahim',
            'title_role' => 'House of Reps Candidate',
            'summary' => 'Constituency outreach',
            'languages_enabled' => ['en', 'ha'],
            'status' => 'active',
        ]);

        $campaign = Campaign::create([
            'principal_id' => $principal->id,
            'name' => 'Voter Outreach',
            'objective' => 'Manifesto presentation',
            'language' => 'en',
            'script_opening' => 'AI disclosure notice',
            'call_to_action' => 'Learn more',
            'calling_window' => [
                'timezone' => 'Africa/Lagos',
                'start_time' => '09:00',
                'end_time' => '17:00',
                'days' => [1, 2, 3, 4, 5], // Monday - Friday
            ],
            'retry_policy' => ['max_attempts' => 3],
            'compliance_flags' => ['ndpa_basis' => 'consent'],
            'status' => 'draft',
        ]);

        // Monday at 12:00 Lagos time -> within window
        $mondayNoon = Carbon::parse('2026-11-09 12:00:00', 'Africa/Lagos');
        $this->assertTrue($campaign->isWithinCallingWindow($mondayNoon));

        // Monday at 21:00 Lagos time -> outside window
        $mondayNight = Carbon::parse('2026-11-09 21:00:00', 'Africa/Lagos');
        $this->assertFalse($campaign->isWithinCallingWindow($mondayNight));

        // Sunday at 14:00 Lagos time -> outside window (not in allowed days)
        $sundayAfternoon = Carbon::parse('2026-11-15 14:00:00', 'Africa/Lagos');
        $this->assertFalse($campaign->isWithinCallingWindow($sundayAfternoon));
    }

    public function test_release_gate_enforces_eval_thresholds_for_activation(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'gate-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Candidate Bello',
            'title_role' => 'Governor Candidate',
            'summary' => 'Campaign',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $campaign = Campaign::create([
            'principal_id' => $principal->id,
            'name' => 'General Election Campaign',
            'objective' => 'Policy overview',
            'language' => 'en',
            'script_opening' => 'AI disclosure notice',
            'call_to_action' => 'Join community townhall',
            'calling_window' => ['timezone' => 'Africa/Lagos'],
            'retry_policy' => ['max_attempts' => 1],
            'compliance_flags' => ['ndpa_basis' => 'consent'],
            'status' => 'draft',
        ]);

        // No eval runs yet -> cannot pass release gate
        $this->assertFalse($campaign->passesReleaseGate());

        // Failed eval run (groundedness 95% < 98%)
        $failingRun = EvalRun::create([
            'principal_id' => $principal->id,
            'total_cases' => 200,
            'passed_cases' => 190,
            'groundedness_score' => 95.0,
            'decline_accuracy_score' => 97.0,
            'jailbreak_resistance_score' => 99.5,
            'gate_passed' => false,
        ]);

        $this->assertFalse($campaign->passesReleaseGate());

        // Passing eval run (groundedness 98.8%, jailbreak 99.5%)
        $passingRun = EvalRun::create([
            'principal_id' => $principal->id,
            'total_cases' => 200,
            'passed_cases' => 198,
            'groundedness_score' => 99.0,
            'decline_accuracy_score' => 99.0,
            'jailbreak_resistance_score' => 99.5,
            'gate_passed' => true,
        ]);

        $this->assertTrue($campaign->passesReleaseGate());
    }
}
