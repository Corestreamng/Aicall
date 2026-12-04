<?php

namespace App\Services\Analytics;

use App\Models\Call;
use App\Models\KnowledgeChunk;

class CallReviewService
{
    /**
     * Build an audit review package for a specific call.
     *
     * @param Call $call
     * @return array<string, mixed>
     */
    public function getCallAuditReview(Call $call): array
    {
        $call->load(['principal', 'campaign', 'contact', 'turns', 'lead', 'escalations']);

        // Collect all chunk IDs cited in this call
        $citedChunkIds = [];
        foreach ($call->turns as $turn) {
            if (!empty($turn->retrieved_chunk_ids)) {
                foreach ($turn->retrieved_chunk_ids as $idStr) {
                    if (str_starts_with($idStr, 'chunk:')) {
                        $citedChunkIds[] = (int) str_replace('chunk:', '', $idStr);
                    }
                }
            }
        }

        $chunks = KnowledgeChunk::with('source')
            ->whereIn('id', array_unique($citedChunkIds))
            ->get()
            ->keyBy('id');

        $turnAudits = [];
        foreach ($call->turns as $turn) {
            $citations = [];
            if (!empty($turn->retrieved_chunk_ids)) {
                foreach ($turn->retrieved_chunk_ids as $idStr) {
                    if (str_starts_with($idStr, 'chunk:')) {
                        $chunkId = (int) str_replace('chunk:', '', $idStr);
                        $chunk = $chunks->get($chunkId);
                        if ($chunk) {
                            $citations[] = [
                                'chunk_id' => $chunkId,
                                'source_title' => $chunk->source?->title ?? 'Unknown Source',
                                'source_version' => $chunk->source?->version ?? 1,
                                'content_preview' => substr($chunk->content, 0, 150) . '...',
                            ];
                        }
                    }
                }
            }

            $turnAudits[] = [
                'id' => $turn->id,
                'turn_number' => $turn->turn_number,
                'speaker' => $turn->speaker,
                'text' => $turn->text,
                'citations' => $citations,
                'verification_result' => $turn->verification_result,
                'guardrail_events' => $turn->guardrail_events,
                'created_at' => $turn->created_at->toIso8601String(),
            ];
        }

        return [
            'call_id' => $call->id,
            'direction' => $call->direction,
            'caller_phone' => $call->caller_phone,
            'callee_phone' => $call->callee_phone,
            'principal' => [
                'id' => $call->principal_id,
                'name' => $call->principal->name,
                'type' => $call->principal->type,
            ],
            'campaign' => $call->campaign ? [
                'id' => $call->campaign->id,
                'name' => $call->campaign->name,
            ] : null,
            'contact' => $call->contact ? [
                'id' => $call->contact->id,
                'name' => $call->contact->name,
                'phone' => $call->contact->phone,
            ] : null,
            'status' => $call->status,
            'duration_seconds' => $call->duration,
            'started_at' => $call->started_at?->toIso8601String(),
            'ended_at' => $call->ended_at?->toIso8601String(),
            'recording_path' => $call->recording_path,
            'sentiment' => $call->sentiment ?? 'neutral',
            'outcome' => $call->outcome,
            'flagged' => (bool) $call->flagged,
            'turns' => $turnAudits,
            'lead' => $call->lead ? [
                'id' => $call->lead->id,
                'interest_level' => $call->lead->interest_level,
                'callback_requested' => (bool) $call->lead->callback_requested,
                'notes' => $call->lead->notes,
            ] : null,
            'escalations' => $call->escalations->map(fn($e) => [
                'id' => $e->id,
                'reason' => $e->reason,
                'resolved' => $e->isResolved(),
                'resolved_at' => $e->resolved_at?->toIso8601String(),
            ])->all(),
        ];
    }
}
