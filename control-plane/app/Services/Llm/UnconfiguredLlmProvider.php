<?php

namespace App\Services\Llm;

use App\Services\Llm\Contracts\LlmProviderInterface;
use RuntimeException;

/**
 * Bound when no AI model key is configured. Never fabricates answers:
 * every request fails, so the pipeline falls back to the safe decline + callback offer.
 */
class UnconfiguredLlmProvider implements LlmProviderInterface
{
    public function generate(string $systemPrompt, string $userMessage, array $options = []): string
    {
        throw new RuntimeException('No AI model is configured. Add an LLM API key in System Settings > AI Model.');
    }

    public function getName(): string
    {
        return 'unconfigured';
    }
}
