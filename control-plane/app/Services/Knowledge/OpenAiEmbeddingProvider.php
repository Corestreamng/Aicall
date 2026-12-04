<?php

namespace App\Services\Knowledge;

use App\Services\Knowledge\Contracts\EmbeddingProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiEmbeddingProvider implements EmbeddingProviderInterface
{
    protected string $apiKey;
    protected string $model;
    protected int $dimensions;

    public function __construct(
        ?string $apiKey = null,
        string $model = 'text-embedding-3-small',
        int $dimensions = 1536
    ) {
        $this->apiKey = $apiKey ?? (string) config('integrations.openai_api_key', '');
        $this->model = $model;
        $this->dimensions = $dimensions;
    }

    public function embed(string $text): array
    {
        $batch = $this->embedBatch([$text]);
        return $batch[0] ?? [];
    }

    public function embedBatch(array $texts): array
    {
        if (empty($texts)) {
            return [];
        }

        if (empty($this->apiKey)) {
            throw new RuntimeException('OpenAI API key is missing. Set OPENAI_API_KEY in .env.');
        }

        $response = Http::withToken($this->apiKey)
            ->timeout(15)
            ->retry(2, 500)
            ->post('https://api.openai.com/v1/embeddings', [
                'model' => $this->model,
                'input' => array_values($texts),
                'dimensions' => $this->dimensions,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Failed to generate embeddings: ' . $response->body());
        }

        $data = $response->json('data');
        if (!is_array($data)) {
            throw new RuntimeException('Invalid response format from OpenAI embeddings API.');
        }

        // Sort by index to maintain original order
        usort($data, fn($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        return array_map(fn($item) => $item['embedding'] ?? [], $data);
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }
}
