<?php



namespace App\Services\Knowledge;

use App\Services\Knowledge\Contracts\EmbeddingProviderInterface;

class LexicalEmbeddingProvider implements EmbeddingProviderInterface
{
    protected int $dimensions;

    public function __construct(int $dimensions = 1536)
    {
        $this->dimensions = $dimensions;
    }

    public function embed(string $text): array
    {
        return $this->generateDeterministicVector($text);
    }

    public function embedBatch(array $texts): array
    {
        return array_map(fn($text) => $this->embed($text), $texts);
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    /**
     * Generate a normalized deterministic unit vector for cosine similarity calculations.
     * Tokens with similar keywords produce higher cosine similarity.
     */
    protected function generateDeterministicVector(string $text): array
    {
        $vector = array_fill(0, $this->dimensions, 0.0);
        $words = preg_split('/\s+/', strtolower(trim($text))) ?: [];

        foreach ($words as $word) {
            $hash = crc32($word);
            $index = abs($hash) % $this->dimensions;
            $vector[$index] += 1.0;
        }

        // Normalize to unit length (L2 norm)
        $norm = sqrt(array_sum(array_map(fn($x) => $x * $x, $vector)));
        if ($norm > 0) {
            $vector = array_map(fn($x) => round($x / $norm, 6), $vector);
        } else {
            $vector[0] = 1.0;
        }

        return $vector;
    }
}
