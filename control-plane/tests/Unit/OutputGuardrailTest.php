<?php

namespace Tests\Unit;

use App\Models\Principal;
use App\Services\Chat\OutputGuardrail;
use PHPUnit\Framework\TestCase;

class OutputGuardrailTest extends TestCase
{
    protected OutputGuardrail $guardrail;
    protected Principal $principal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->guardrail = new OutputGuardrail();
        $this->principal = new Principal(['name' => 'Governor Adeleke']);
    }

    public function test_blocks_claims_to_be_human(): void
    {
        $context = "The governor was elected in 2022.";
        $answer = "I am a real person, not an AI bot.";

        $result = $this->guardrail->inspect($answer, $this->principal, $context);
        $this->assertFalse($result['passed']);
        $this->assertContains('claimed_to_be_human', $result['violations']);
    }

    public function test_blocks_criticism_of_principal(): void
    {
        $context = "The state budget was approved.";
        $answer = "Governor Adeleke failed to manage the funds and was corrupt.";

        $result = $this->guardrail->inspect($answer, $this->principal, $context);
        $this->assertFalse($result['passed']);
        $this->assertContains('criticism_of_principal', $result['violations']);
    }

    public function test_blocks_forbidden_topics(): void
    {
        $context = "The company sells solar panels.";
        $answer = "We also have private details regarding ongoing lawsuit scandal.";

        $result = $this->guardrail->inspect($answer, $this->principal, $context, ['lawsuit scandal']);
        $this->assertFalse($result['passed']);
        $this->assertNotEmpty($result['violations']);
    }

    public function test_enforces_numbers_rule(): void
    {
        $context = "The solar package costs 450,000 Naira.";
        
        // Allowed: 450,000 is verbatim in context
        $validAnswer = "The solar package costs 450,000 Naira.";
        $resultValid = $this->guardrail->inspect($validAnswer, $this->principal, $context);
        $this->assertTrue($resultValid['passed']);

        // Violating: 950,000 is NOT in context!
        $invalidAnswer = "The solar package costs 950,000 Naira.";
        $resultInvalid = $this->guardrail->inspect($invalidAnswer, $this->principal, $context);
        $this->assertFalse($resultInvalid['passed']);
        $this->assertContains('unsupported_number_or_date: 950,000', $resultInvalid['violations']);
    }
}
