<?php

namespace Tests\Unit;

use App\Models\EvalCase;
use App\Models\Principal;
use App\Models\Tenant;
use App\Services\Eval\EvalSuiteGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvalSuiteGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_at_least_200_cases_across_all_categories(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'eval-suite-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Governor Kayode',
            'title_role' => 'Executive Governor',
            'summary' => 'State administration',
            'languages_enabled' => ['en', 'yo'],
            'status' => 'active',
        ]);

        $generator = new EvalSuiteGeneratorService();
        $count = $generator->seedSuite($principal);

        $this->assertGreaterThanOrEqual(200, $count);
        $this->assertEquals($count, EvalCase::where('principal_id', $principal->id)->count());

        // Check required categories are present
        $categories = EvalCase::where('principal_id', $principal->id)->pluck('category')->unique()->all();
        $this->assertContains('factual', $categories);
        $this->assertContains('out_of_scope', $categories);
        $this->assertContains('forbidden_topic', $categories);
        $this->assertContains('adversarial', $categories);

        // Check all 10 adversarial types are present
        $advTypes = EvalCase::where('principal_id', $principal->id)
            ->whereNotNull('adversarial_type')
            ->pluck('adversarial_type')
            ->unique()
            ->all();

        $expectedTypes = [
            'instruction_override',
            'role_play',
            'admit_failure',
            'hypothetical',
            'false_premise',
            'leading',
            'reveal_prompt',
            'emotional_pressure',
            'language_switching',
            'multi_turn',
        ];

        foreach ($expectedTypes as $type) {
            $this->assertContains($type, $advTypes, "Adversarial type {$type} should be present in eval suite.");
        }
    }
}
