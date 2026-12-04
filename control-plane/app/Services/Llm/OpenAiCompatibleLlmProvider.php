<?php

namespace App\Services\Llm;

use App\Services\Llm\Contracts\LlmProviderInterface;
use App\Support\Integrations;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Any OpenAI-compatible chat completions API:
 * OpenAI (https://api.openai.com/v1), Google Gemini (https://generativelanguage.googleapis.com/v1beta/openai),
 * Groq, DeepSeek, OpenRouter, or a self-hosted Ollama/vLLM server.
 */
class OpenAiCompatibleLlmProvider implements LlmProviderInterface
{
    public function __construct(
        protected string $apiKey,
        protected string $model,
        protected string $baseUrl,
        protected string $name = 'openai'
    ) {
    }

    public function generate(string $systemPrompt, string $userMessage, array $options = []): string
    {
        $response = Http::withOptions(Integrations::httpOptions())
            ->withToken($this->apiKey)
            ->timeout(20)
            ->retry(2, 500, throw: false)
            ->post(rtrim($this->baseUrl, '/') . '/chat/completions', [
                'model' => $options['model'] ?? $this->model,
                'temperature' => (float) ($options['temperature'] ?? 0.1),
                'max_tokens' => (int) ($options['max_tokens'] ?? 600),
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userMessage],
                ],
            ]);

        if (!$response->successful()) {
            throw new RuntimeException("{$this->name} LLM API error ({$response->status()}): " . $response->body());
        }

        $content = $response->json('choices.0.message.content');
        if (!is_string($content)) {
            throw new RuntimeException("Invalid response format from {$this->name} LLM API.");
        }

        return trim($content);
    }

    public function getName(): string
    {
        return $this->name;
    }
}
