<?php

namespace App\Services\Chat;

use App\Services\Llm\Contracts\LlmProviderInterface;
use Illuminate\Support\Facades\Log;

class Verifier
{
    public function __construct(
        protected LlmProviderInterface $llm
    ) {
    }

    /**
     * Run second-pass verification against verified context.
     *
     * @param string $draftAnswer
     * @param string $verifiedContextText
     * @return array{
     *   supported: bool,
     *   unsupported_claims: list<string>,
     *   policy_violations: list<string>
     * }
     */
    public function verify(string $draftAnswer, string $verifiedContextText): array
    {
        $systemPrompt = <<<PROMPT
You are a strict fact-checker. Given DRAFT_ANSWER and VERIFIED_CONTEXT, list every factual claim in the draft. Mark each as SUPPORTED only if it is directly stated in the context. Also flag: any new promise, any criticism of the principal, any statement about rivals, any claim to be human. Return JSON: {"supported": true|false, "unsupported_claims": [], "policy_violations": []}. If anything is unsupported or violates policy, supported must be false.
PROMPT;

        $userMessage = <<<USER
DRAFT_ANSWER:
{$draftAnswer}

VERIFIED_CONTEXT:
{$verifiedContextText}
USER;

        try {
            $rawResponse = $this->llm->generate($systemPrompt, $userMessage, [
                'temperature' => 0.0,
                'max_tokens' => 400,
            ]);

            // Clean json markdown fences if present
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawResponse)) ?? '';
            $parsed = json_decode($cleaned, true);
            if (!is_array($parsed) && preg_match('/\{.*\}/s', $cleaned, $m)) {
                $parsed = json_decode($m[0], true);
            }

            if (is_array($parsed) && isset($parsed['supported'])) {
                $isSupported = (bool) $parsed['supported'];
                $unsupported = is_array($parsed['unsupported_claims'] ?? null) ? $parsed['unsupported_claims'] : [];
                $violations = is_array($parsed['policy_violations'] ?? null) ? $parsed['policy_violations'] : [];

                if (!empty($unsupported) || !empty($violations)) {
                    $isSupported = false;
                }

                return [
                    'supported' => $isSupported,
                    'unsupported_claims' => array_values($unsupported),
                    'policy_violations' => array_values($violations),
                ];
            }
        } catch (\Throwable $e) {
            Log::error("Verifier LLM call failed: " . $e->getMessage());
        }

        // Fail-safe: if verifier cannot confirm, treat as unsupported
        return [
            'supported' => false,
            'unsupported_claims' => ['verification_call_failed'],
            'policy_violations' => [],
        ];
    }
}
