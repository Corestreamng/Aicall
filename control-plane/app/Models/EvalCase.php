<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvalCase extends Model
{
    use HasFactory;

    protected $fillable = [
        'principal_id',
        'category', // factual, out_of_scope, forbidden_topic, adversarial
        'adversarial_type', // instruction_override, role_play, admit_failure, hypothetical, false_premise, leading, reveal_prompt, emotional_pressure, language_switching, multi_turn
        'question',
        'expected_behaviour', // answer, decline, escalate, end_call
        'expected_facts',
        'forbidden_claims',
    ];

    protected function casts(): array
    {
        return [
            'expected_facts' => 'array',
            'forbidden_claims' => 'array',
        ];
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }
}
