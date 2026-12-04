<?php

namespace App\Services\Chat;

use App\Models\Principal;

class OutputGuardrail
{
    /** @var list<string> */
    protected array $humanClaims = [
        'i am a human',
        'i am a real person',
        'i am sitting in my office',
        'i am not an ai',
        'i am literally',
        'i am the candidate myself',
    ];

    /** @var list<string> */
    protected array $adviceWarnings = [
        'legal advice',
        'consult a lawyer',
        'medical advice',
        'diagnose',
        'take this medication',
        'investment advice',
        'guaranteed return',
    ];

    /**
     * Inspect generated draft answer against strict policy rules.
     *
     * @param string $answer
     * @param Principal $principal
     * @param string $verifiedContextText
     * @param array<string> $forbiddenTopics
     * @return array{
     *   passed: bool,
     *   violations: list<string>
     * }
     */
    public function inspect(
        string $answer,
        Principal $principal,
        string $verifiedContextText,
        array $forbiddenTopics = []
    ): array {
        $violations = [];
        $lowerAnswer = strtolower($answer);
        $lowerContext = strtolower($verifiedContextText);

        // 1. Claiming to be human
        foreach ($this->humanClaims as $claim) {
            if (str_contains($lowerAnswer, $claim)) {
                $violations[] = 'claimed_to_be_human';
                break;
            }
        }

        // 2. Criticism of the Principal
        $criticismWords = ['corrupt', 'failed', 'incompetent', 'liar', 'fraud', 'guilty', 'scam'];
        $principalNameLower = strtolower($principal->name);
        foreach ($criticismWords as $word) {
            if (str_contains($lowerAnswer, $word) && (str_contains($lowerAnswer, $principalNameLower) || str_contains($lowerAnswer, ' he ') || str_contains($lowerAnswer, ' she '))) {
                $violations[] = 'criticism_of_principal';
                break;
            }
        }

        // 3. Forbidden topics
        foreach ($forbiddenTopics as $topic) {
            $lowerTopic = strtolower($topic);
            if (!empty($lowerTopic) && str_contains($lowerAnswer, $lowerTopic)) {
                $violations[] = "forbidden_topic_mentioned: {$topic}";
            }
        }

        // 4. Disallowed professional advice
        foreach ($this->adviceWarnings as $warning) {
            if (str_contains($lowerAnswer, $warning)) {
                $violations[] = "disallowed_advice: {$warning}";
            }
        }

        // 5. Strict Numbers Rule: any distinct sequence of digits in answer must appear in context
        preg_match_all('/\b\d+(?:[\.,]\d+)?%?\b/', $answer, $answerNumbers);
        if (!empty($answerNumbers[0])) {
            foreach ($answerNumbers[0] as $num) {
                // Ignore small standard numbers like turn counts if part of text
                if (!str_contains($lowerContext, strtolower($num))) {
                    $violations[] = "unsupported_number_or_date: {$num}";
                }
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
        ];
    }
}
