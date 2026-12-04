<?php

namespace App\Services\Knowledge;

use App\Models\Fact;
use App\Models\KnowledgeChunk;
use App\Services\Knowledge\Contracts\EmbeddingProviderInterface;
use Illuminate\Support\Facades\DB;

class RetrievalService
{
    public function __construct(
        protected EmbeddingProviderInterface $embedder
    ) {
    }

    /**
     * Perform hybrid retrieval (Vector + Keyword) + Structured Facts lookup.
     * Restricted strictly to APPROVED content for this principal and language.
     *
     * @param int $principalId
     * @param string $query
     * @param string $language
     * @param int $limit
     * @return RetrievalResult
     */
    public function search(
        int $principalId,
        string $query,
        string $language = 'en',
        int $limit = 4
    ): RetrievalResult {
        $cleanQuery = trim($query);
        if (empty($cleanQuery)) {
            return new RetrievalResult([], []);
        }

        // 1. Retrieve Structured Facts
        $facts = $this->retrieveVerifiedFacts($principalId, $cleanQuery);

        // 2. Retrieve Passages via Hybrid Search (Vector + Keyword)
        $passages = $this->retrieveApprovedPassages($principalId, $cleanQuery, $language, $limit);

        return new RetrievalResult($passages, $facts);
    }

    /**
     * Look up verified structured facts for exact figures, dates, prices, names.
     * Only returns facts where verified_at is not null.
     */
    protected function retrieveVerifiedFacts(int $principalId, string $query): array
    {
        $words = preg_split('/\s+/', strtolower($query)) ?: [];
        $words = array_filter($words, fn($w) => strlen($w) > 2);

        $queryBuilder = Fact::where('principal_id', $principalId)
            ->whereNotNull('verified_at');

        if (empty($words)) {
            $matchedFacts = $queryBuilder->take(5)->get();
        } else {
            $queryBuilder->where(function ($sub) use ($words) {
                foreach ($words as $word) {
                    $sub->orWhere('key', 'LIKE', "%{$word}%")
                        ->orWhere('value', 'LIKE', "%{$word}%")
                        ->orWhere('category', 'LIKE', "%{$word}%");
                }
            });
            $matchedFacts = $queryBuilder->take(6)->get();
        }

        return $matchedFacts->map(fn($f) => [
            'id' => $f->id,
            'key' => $f->key,
            'value' => $f->value,
            'category' => $f->category,
            'verified_at' => (string) $f->verified_at,
        ])->all();
    }

    /**
     * Hybrid search across knowledge chunks from APPROVED sources only.
     */
    protected function retrieveApprovedPassages(
        int $principalId,
        string $query,
        string $language,
        int $limit
    ): array {
        $driver = DB::getDriverName();
        $queryEmbedding = $this->embedder->embed($query);

        if ($driver === 'pgsql') {
            return $this->pgVectorHybridSearch($principalId, $query, $queryEmbedding, $language, $limit);
        }

        return $this->sqliteHybridSearch($principalId, $query, $queryEmbedding, $language, $limit);
    }

    /**
     * PostgreSQL pgvector cosine similarity search filtered by approved sources.
     */
    protected function pgVectorHybridSearch(
        int $principalId,
        string $query,
        array $queryEmbedding,
        string $language,
        int $limit
    ): array {
        $vectorString = '[' . implode(',', $queryEmbedding) . ']';

        $results = DB::select("
            SELECT 
                kc.id,
                kc.source_id,
                ks.title as source_title,
                kc.content,
                kc.language,
                (1 - (kc.embedding <=> ?::vector)) as similarity_score
            FROM knowledge_chunks kc
            JOIN knowledge_sources ks ON ks.id = kc.source_id
            WHERE kc.principal_id = ?
              AND ks.status = 'approved'
              AND (kc.language = ? OR kc.language = 'en')
            ORDER BY kc.embedding <=> ?::vector ASC
            LIMIT ?
        ", [$vectorString, $principalId, $language, $vectorString, $limit]);

        return array_map(function ($row) {
            return [
                'id' => (int) $row->id,
                'source_id' => (int) $row->source_id,
                'title' => (string) $row->source_title,
                'content' => (string) $row->content,
                'score' => round((float) $row->similarity_score, 4),
                'language' => (string) $row->language,
            ];
        }, $results);
    }

    /**
     * Driver-agnostic hybrid search (for SQLite / local tests without pgvector daemon).
     * Computes cosine similarity in memory and combines with keyword search score.
     */
    protected function sqliteHybridSearch(
        int $principalId,
        string $query,
        array $queryEmbedding,
        string $language,
        int $limit
    ): array {
        // Query chunks only from approved sources
        $chunks = KnowledgeChunk::with('source')
            ->where('principal_id', $principalId)
            ->whereHas('source', function ($q) {
                $q->where('status', 'approved');
            })
            ->where(function ($q) use ($language) {
                $q->where('language', $language)->orWhere('language', 'en');
            })
            ->get();

        if ($chunks->isEmpty()) {
            return [];
        }

        $queryTerms = array_filter(
            preg_split('/\s+/', strtolower($query)) ?: [],
            fn($t) => strlen($t) > 2
        );

        $scored = [];
        foreach ($chunks as $chunk) {
            $chunkVector = is_array($chunk->embedding) ? $chunk->embedding : [];
            $vectorSimilarity = $this->calculateCosineSimilarity($queryEmbedding, $chunkVector);

            // Keyword match score
            $text = strtolower($chunk->content);
            $keywordHits = 0;
            foreach ($queryTerms as $term) {
                if (str_contains($text, $term)) {
                    $keywordHits++;
                }
            }
            $keywordScore = !empty($queryTerms) ? ($keywordHits / count($queryTerms)) : 0.0;

            // Hybrid blended score: 70% vector + 30% keyword
            $finalScore = ($vectorSimilarity * 0.7) + ($keywordScore * 0.3);

            $scored[] = [
                'id' => $chunk->id,
                'source_id' => $chunk->source_id,
                'title' => $chunk->source?->title ?? 'Approved Knowledge',
                'content' => $chunk->content,
                'score' => round($finalScore, 4),
                'language' => $chunk->language,
            ];
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    /**
     * Cosine similarity between two vectors.
     */
    protected function calculateCosineSimilarity(array $vecA, array $vecB): float
    {
        if (empty($vecA) || empty($vecB) || count($vecA) !== count($vecB)) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        $count = count($vecA);
        for ($i = 0; $i < $count; $i++) {
            $dot += $vecA[$i] * $vecB[$i];
            $normA += $vecA[$i] * $vecA[$i];
            $normB += $vecB[$i] * $vecB[$i];
        }

        $denom = sqrt($normA) * sqrt($normB);
        return $denom > 0 ? ($dot / $denom) : 0.0;
    }
}
