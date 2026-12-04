<?php

namespace Tests\Unit;

use App\Services\Chat\Verifier;
use Tests\Support\MockLlmProvider;
use PHPUnit\Framework\TestCase;

class VerifierTest extends TestCase
{
    public function test_verifier_confirms_grounded_answer(): void
    {
        $mockLlm = new MockLlmProvider();
        $verifier = new Verifier($mockLlm);

        $context = "The clinic opens at 8:00 AM Monday through Saturday.";
        $draft = "The clinic is open from 8:00 AM on weekdays and Saturday.";

        $result = $verifier->verify($draft, $context);
        $this->assertTrue($result['supported']);
        $this->assertEmpty($result['unsupported_claims']);
    }

    public function test_verifier_flags_unsupported_claims(): void
    {
        $mockLlm = new MockLlmProvider();
        $verifier = new Verifier($mockLlm);

        $context = "The clinic opens at 8:00 AM.";
        // Trigger simulated failure in MockLlmProvider
        $draft = "The clinic offers UNSUPPORTED_DRAFT free surgeries.";

        $result = $verifier->verify($draft, $context);
        $this->assertFalse($result['supported']);
        $this->assertNotEmpty($result['unsupported_claims']);
    }
}
