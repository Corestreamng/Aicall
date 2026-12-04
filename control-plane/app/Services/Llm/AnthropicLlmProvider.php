<?php

namespace App\Services\Llm;

use App\Services\Llm\Contracts\LlmProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AnthropicLlmProvider implements LlmProviderInterface
{
    protected string $apiKey;
    protected string $model;

    public function __construct(
        ?string $apiKey = null,
        string $model = 'claude-3-5-sonnet-20241022'
    ) {
        $this->apiKey = $apiKey ?? (string) config('integrations.llm_api_key', '');
        $this->model = $model;
    }

    public function generate(string $systemPrompt, string $userMessage, array $options = []): string
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('Anthropic API key is missing. Set ANTHROPIC_API_KEY in .env.');
        }

        $model = $options['model'] ?? $this->model;
        $maxTokens = (int) ($options['max_tokens'] ?? 600);
        $temperature = (float) ($options['temperature'] ?? 0.0);

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])
        ->timeout(15)
        ->retry(2, 500)
        ->post('https://api.anthropic.com/v1/messages', [
            'model' => $model,
            'max_tokens' => $maxTokens,
            'temperature' => $temperature,
            'system' => $systemPrompt,
            'messages' => [
                ['role' => 'user', 'content' => $userMessage],
            ],
        ]);

        if (!$response->successful()) {
            throw new RuntimeException('Anthropic API error: ' . $response->body());
        }

        $content = $response->json('content.0.text');
        if (!is_string($content)) {
            throw new RuntimeException('Invalid response format from Anthropic API.');
        }

        return trim($content);
    }

    public function getName(): string
    {
        return 'anthropic';
    }
}
