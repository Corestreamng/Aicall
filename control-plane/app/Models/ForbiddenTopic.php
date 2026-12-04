<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForbiddenTopic extends Model
{
    use HasFactory;

    protected $fillable = [
        'principal_id',
        'topic',
        'action', // decline, escalate, end_call
        'approved_response',
    ];

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }
}
