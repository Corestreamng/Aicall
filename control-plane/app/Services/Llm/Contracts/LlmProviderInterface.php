<?php

namespace App\Services\Llm\Contracts;

interface LlmProviderInterface
{
    /**
     * Send a prompt to the LLM and return the generated text.
     *
     * @param string $systemPrompt
     * @param string $userMessage
     * @param array<string, mixed> $options
     * @return string
     */
    public function generate(string $systemPrompt, string $userMessage, array $options = []): string;

    /**
     * Provider name identifier.
     */
    public function getName(): string;
}
