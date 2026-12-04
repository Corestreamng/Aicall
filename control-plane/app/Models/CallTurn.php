<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallTurn extends Model
{
    use HasFactory;

    protected $fillable = [
        'call_id',
        'turn_number',
        'speaker', // caller, agent
        'text',
        'retrieved_chunk_ids',
        'verification_result',
        'guardrail_events',
        'watermark_id',
        'watermark_signature',
    ];

    protected function casts(): array
    {
        return [
            'turn_number' => 'integer',
            'retrieved_chunk_ids' => 'array',
            'verification_result' => 'array',
            'guardrail_events' => 'array',
        ];
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }
}
