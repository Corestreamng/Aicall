<?php

namespace App\Services\Knowledge;

use App\Jobs\ProcessKnowledgeSourceJob;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KnowledgeIngestionService
{
    /**
     * Create a new knowledge source in draft status.
     *
     * @param array<string, mixed> $data
     * @param User|null $creator
     * @return KnowledgeSource
     */
    public function createSource(array $data, ?User $creator = null): KnowledgeSource
    {
        return DB::transaction(function () use ($data, $creator) {
            $source = KnowledgeSource::create([
                'principal_id' => $data['principal_id'],
                'type' => $data['type'], // document, url, manual_faq, fact
                'title' => $data['title'],
                'raw_content' => $data['raw_content'],
                'file_path' => $data['file_path'] ?? null,
                'status' => 'draft', // Always draft on creation
                'version' => 1,
            ]);

            // Synchronously or asynchronously chunk and embed
            if ($data['process_now'] ?? true) {
                app(ProcessKnowledgeSourceJob::class, ['source' => $source])->handle(
                    app(ChunkingService::class),
                    app(Contracts\EmbeddingProviderInterface::class)
                );
            } else {
                ProcessKnowledgeSourceJob::dispatch($source);
            }

            return $source;
        });
    }

    /**
     * Update an existing knowledge source. If content changed, bump version and reset status to draft!
     */
    public function updateSource(KnowledgeSource $source, array $data, ?User $updater = null): KnowledgeSource
    {
        return DB::transaction(function () use ($source, $data) {
            $contentChanged = isset($data['raw_content']) && $data['raw_content'] !== $source->raw_content;

            $source->title = $data['title'] ?? $source->title;
            $source->type = $data['type'] ?? $source->type;
            if (isset($data['file_path'])) {
                $source->file_path = $data['file_path'];
            }

            if ($contentChanged) {
                $source->raw_content = $data['raw_content'];
                $source->version += 1;
                $source->status = 'draft'; // Re-approval is strictly required on content edit
                $source->approved_by = null;
                $source->approved_at = null;
            }

            $source->save();

            if ($contentChanged) {
                if ($data['process_now'] ?? true) {
                    app(ProcessKnowledgeSourceJob::class, ['source' => $source])->handle(
                        app(ChunkingService::class),
                        app(Contracts\EmbeddingProviderInterface::class)
                    );
                } else {
                    ProcessKnowledgeSourceJob::dispatch($source);
                }
            }

            return $source;
        });
    }

    /**
     * Approve a knowledge source. Only approved sources can be retrieved by the call runtime.
     */
    public function approveSource(KnowledgeSource $source, User $admin): KnowledgeSource
    {
        $source->update([
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        // Ensure chunks are processed
        if ($source->chunks()->count() === 0) {
            app(ProcessKnowledgeSourceJob::class, ['source' => $source])->handle(
                app(ChunkingService::class),
                app(Contracts\EmbeddingProviderInterface::class)
            );
        }

        return $source->fresh();
    }

    /**
     * Archive a knowledge source. Immediately removes it from live call retrieval.
     */
    public function archiveSource(KnowledgeSource $source): KnowledgeSource
    {
        $source->update([
            'status' => 'archived',
        ]);

        return $source;
    }
}
