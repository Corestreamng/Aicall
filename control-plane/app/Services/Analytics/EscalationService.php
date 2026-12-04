<?php

namespace App\Services\Analytics;

use App\Models\Escalation;
use App\Models\UnansweredQuestion;
use App\Models\User;

class EscalationService
{
    /**
     * Assign an escalation to a human supervisor/operator.
     */
    public function assign(Escalation $escalation, User $operator): Escalation
    {
        $escalation->update([
            'assigned_to' => $operator->id,
        ]);

        return $escalation->fresh();
    }

    /**
     * Resolve an escalation with resolution notes and timestamp.
     */
    public function resolve(Escalation $escalation, string $notes, ?User $operator = null): Escalation
    {
        $data = [
            'resolved_at' => now(),
            'resolution_notes' => $notes,
        ];

        if ($operator && !$escalation->assigned_to) {
            $data['assigned_to'] = $operator->id;
        }

        $escalation->update($data);

        return $escalation->fresh();
    }

    /**
     * Triage an unanswered question.
     * Status can be 'addressed' (e.g. after adding to knowledge base) or 'dismissed'.
     */
    public function triageUnansweredQuestion(
        UnansweredQuestion $question,
        string $status = 'addressed',
        ?string $adminNotes = null
    ): UnansweredQuestion {
        $question->update([
            'status' => $status,
            'admin_notes' => $adminNotes ?? $question->admin_notes,
        ]);

        return $question->fresh();
    }
}
