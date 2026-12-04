<?php

namespace App\Services\Knowledge;

class ChunkingService
{
    protected int $targetTokens;
    protected int $overlapTokens;

    public function __construct(int $targetTokens = 400, int $overlapTokens = 50)
    {
        $this->targetTokens = $targetTokens;
        $this->overlapTokens = $overlapTokens;
    }

    /**
     * Chunk text into segments of approximately targetTokens with overlapTokens overlap.
     *
     * @param string $text
     * @param array<string, mixed> $baseMetadata
     * @return array<array{content: string, metadata: array<string, mixed>}>
     */
    public function chunk(string $text, array $baseMetadata = []): array
    {
        $cleanText = trim(preg_replace('/\r\n|\r/', "\n", $text) ?? '');
        if (empty($cleanText)) {
            return [];
        }

        // Split primarily by double newlines (paragraphs)
        $paragraphs = preg_split('/\n{2,}/', $cleanText);
        if (!$paragraphs || empty($paragraphs)) {
            $paragraphs = [$cleanText];
        }

        $chunks = [];
        $currentWords = [];
        $currentLength = 0;
        $chunkIndex = 0;

        foreach ($paragraphs as $paragraph) {
            $words = preg_split('/\s+/', trim($paragraph)) ?: [];
            if (empty($words)) {
                continue;
            }

            $paragraphWordCount = count($words);

            // If a single paragraph is larger than targetTokens, chunk it by sentences or word blocks
            if ($paragraphWordCount > $this->targetTokens) {
                $subChunks = $this->chunkWords($words);
                foreach ($subChunks as $subWords) {
                    if (!empty($currentWords)) {
                        $chunks[] = $this->buildChunk($currentWords, $chunkIndex++, $baseMetadata);
                        $currentWords = $this->getOverlap($currentWords);
                    }
                    $chunks[] = $this->buildChunk($subWords, $chunkIndex++, $baseMetadata);
                }
                $currentWords = [];
                $currentLength = 0;
                continue;
            }

            // Normal accumulation
            if (($currentLength + $paragraphWordCount) > $this->targetTokens) {
                $chunks[] = $this->buildChunk($currentWords, $chunkIndex++, $baseMetadata);
                // Carry over overlap
                $currentWords = $this->getOverlap($currentWords);
                $currentLength = count($currentWords);
            }

            $currentWords = array_merge($currentWords, $words);
            $currentLength += $paragraphWordCount;
        }

        if (!empty($currentWords)) {
            $chunks[] = $this->buildChunk($currentWords, $chunkIndex++, $baseMetadata);
        }

        return $chunks;
    }

    /**
     * Chunk a long word list into pieces with overlap.
     */
    protected function chunkWords(array $words): array
    {
        $result = [];
        $total = count($words);
        $start = 0;

        while ($start < $total) {
            $slice = array_slice($words, $start, $this->targetTokens);
            $result[] = $slice;
            $start += ($this->targetTokens - $this->overlapTokens);
        }

        return $result;
    }

    /**
     * Get the trailing words for overlap.
     */
    protected function getOverlap(array $words): array
    {
        if (count($words) <= $this->overlapTokens) {
            return $words;
        }

        return array_slice($words, -$this->overlapTokens);
    }

    /**
     * Build the chunk array structure.
     */
    protected function buildChunk(array $words, int $index, array $baseMetadata): array
    {
        $content = implode(' ', $words);
        $wordCount = count($words);

        return [
            'content' => $content,
            'metadata' => array_merge($baseMetadata, [
                'chunk_index' => $index,
                'word_count' => $wordCount,
                'estimated_tokens' => (int) round($wordCount * 1.3),
            ]),
        ];
    }
}
