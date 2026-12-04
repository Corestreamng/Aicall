<?php

namespace App\Jobs;

use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;
use App\Services\Knowledge\ChunkingService;
use App\Services\Knowledge\Contracts\EmbeddingProviderInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessKnowledgeSourceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 180;
    public int $tries = 3;

    public function __construct(public KnowledgeSource $source)
    {
    }

    public function handle(
        ChunkingService $chunker,
        EmbeddingProviderInterface $embedder
    ): void {
        Log::info("Processing knowledge source #{$this->source->id}: '{$this->source->title}'");

        $chunks = $chunker->chunk($this->source->raw_content, [
            'source_id' => $this->source->id,
            'source_title' => $this->source->title,
            'source_type' => $this->source->type,
            'version' => $this->source->version,
        ]);

        if (empty($chunks)) {
            Log::warning("No chunks generated for source #{$this->source->id}");
            return;
        }

        $texts = array_column($chunks, 'content');
        $embeddings = $embedder->embedBatch($texts);

        $driver = DB::getDriverName();

        DB::transaction(function () use ($chunks, $embeddings, $driver) {
            // Remove previous chunks for this source (for idempotency and version updates)
            $this->source->chunks()->delete();

            foreach ($chunks as $index => $chunkData) {
                $vector = $embeddings[$index] ?? [];
                
                $chunk = new KnowledgeChunk([
                    'source_id' => $this->source->id,
                    'principal_id' => $this->source->principal_id,
                    'content' => $chunkData['content'],
                    'language' => $this->source->metadata['language'] ?? 'en',
                    'metadata' => $chunkData['metadata'],
                ]);

                if ($driver === 'pgsql') {
                    $chunk->save();
                    // Set pgvector column
                    $vectorString = '[' . implode(',', $vector) . ']';
                    DB::statement(
                        'UPDATE knowledge_chunks SET embedding = ?::vector WHERE id = ?',
                        [$vectorString, $chunk->id]
                    );
                } else {
                    $chunk->embedding = $vector;
                    $chunk->save();
                }
            }
        });

        Log::info("Successfully indexed " . count($chunks) . " chunks for source #{$this->source->id}");
    }
}
