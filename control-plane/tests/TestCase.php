<?php

namespace Tests;

use App\Models\User;
use App\Services\Llm\Contracts\LlmProviderInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Support\MockLlmProvider;

abstract class TestCase extends BaseTestCase
{
    /** Set to false in a test class to exercise guest behaviour. */
    protected bool $authenticateByDefault = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Deterministic offline model for automated tests only (never used in production).
        $this->app->bind(LlmProviderInterface::class, fn () => new MockLlmProvider());

        // Never hit real carriers from the test suite.
        Http::preventStrayRequests();
        Http::fake([
            'voice.africastalking.com/*' => Http::response([
                'entries' => [['phoneNumber' => '+2348031112233', 'sessionId' => 'ATVId_out_1', 'status' => 'Queued']],
                'errorMessage' => 'None',
            ], 200),
        ]);

        if ($this->authenticateByDefault) {
            $this->actingAs((new User())->forceFill(['name' => 'Test Operator', 'email' => 'operator@test.local']));
        }
    }
}
