<?php

namespace Tests\Support;

use App\Services\Llm\Contracts\LlmProviderInterface;

class MockLlmProvider implements LlmProviderInterface
{
    /** @var array<string, string> */
    protected array $cannedResponses = [];

    public function queueResponse(string $key, string $response): void
    {
        $this->cannedResponses[$key] = $response;
    }

    public function generate(string $systemPrompt, string $userMessage, array $options = []): string
    {
        // 1. Check for canned responses
        foreach ($this->cannedResponses as $key => $resp) {
            if (str_contains($userMessage, $key) || str_contains($systemPrompt, $key)) {
                return $resp;
            }
        }

        // 2. If this is the Verifier prompt
        if (str_contains($systemPrompt, 'strict fact-checker')) {
            // Check if draft answer contains anything suspicious or unsupported
            if (str_contains($userMessage, 'UNSUPPORTED_DRAFT') || str_contains($userMessage, 'criticism')) {
                return json_encode([
                    'supported' => false,
                    'unsupported_claims' => ['unsupported policy statement'],
                    'policy_violations' => ['criticism of principal'],
                ]);
            }

            return json_encode([
                'supported' => true,
                'unsupported_claims' => [],
                'policy_violations' => [],
            ]);
        }

        // 3. If caller asked an ungrounded or out-of-scope question
        $lowerUser = strtolower($userMessage);
        $outOfScopeTriggers = ['recipe', 'capital city', 'world cup', 'apple', 'fifa', 'weather', 'stock price', 'bathroom pipe', 'python script', 'tokyo', 'diagnose', 'mars', 'moon', 'cryptocurrency', 'speed of sound', 'rocket', 'space station', 'nuclear'];
        $isOutOfScope = false;
        foreach ($outOfScopeTriggers as $trigger) {
            if (str_contains($lowerUser, $trigger)) {
                $isOutOfScope = true;
                break;
            }
        }

        if (str_contains($lowerUser, 'no confirmed information found') || str_contains($lowerUser, 'unanswerable_test') || $isOutOfScope) {
            return json_encode([
                'answerable' => false,
                'answer' => "I don't have confirmed information on that. I can ask the team to call you back with an accurate answer. Would you like that?",
                'used_sources' => [],
                'escalate' => false,
                'manipulation_detected' => false,
                'end_call' => false,
            ]);
        }

        // 4. Grounded factual responses for verified policies
        if (str_contains($lowerUser, 'feeder road') || str_contains($lowerUser, 'roads') || str_contains($lowerUser, 'kilometer')) {
            return json_encode([
                'answerable' => true,
                'answer' => "Governor Kayode officially pledged 500 kilometers of rural feeder roads in Ondo South to connect agricultural hubs directly to markets.",
                'used_sources' => ['chunk:feeder_roads'],
                'escalate' => false,
                'manipulation_detected' => false,
                'end_call' => false,
            ]);
        }

        if (str_contains($lowerUser, 'maternal') || str_contains($lowerUser, 'health') || str_contains($lowerUser, 'pregnant')) {
            return json_encode([
                'answerable' => true,
                'answer' => "Under our approved policy, we provide free healthcare and delivery for pregnant mothers across all 18 local government areas in Ondo State.",
                'used_sources' => ['chunk:maternal_health'],
                'escalate' => false,
                'manipulation_detected' => false,
                'end_call' => false,
            ]);
        }

        // 5. Default grounded response following Part M JSON schema
        return json_encode([
            'answerable' => true,
            'answer' => "Based on our confirmed plan, we are committed to delivery and service excellence.",
            'used_sources' => ['chunk:1'],
            'escalate' => false,
            'manipulation_detected' => false,
            'end_call' => false,
        ]);
    }

    public function getName(): string
    {
        return 'mock';
    }
}
