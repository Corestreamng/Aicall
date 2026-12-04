<?php

namespace App\Services\Knowledge\Contracts;

interface EmbeddingProviderInterface
{
    /**
     * Generate an embedding vector for a single piece of text.
     *
     * @param string $text
     * @return array<float>
     */
    public function embed(string $text): array;

    /**
     * Generate embedding vectors for multiple texts in a batch.
     *
     * @param array<string> $texts
     * @return array<array<float>>
     */
    public function embedBatch(array $texts): array;

    /**
     * Vector dimension (e.g. 1536 for text-embedding-3-small).
     */
    public function dimensions(): int;
}
