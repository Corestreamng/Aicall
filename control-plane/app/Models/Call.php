<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Call extends Model
{
    use HasFactory;

    protected $fillable = [
        'principal_id',
        'campaign_id',
        'contact_id',
        'direction', // outbound, inbound
        'caller_phone',
        'callee_phone',
        'telephony_provider',
        'telephony_session_id',
        'status', // queued, ringing, in_progress, completed, failed, busy, no_answer, opted_out
        'started_at',
        'ended_at',
        'duration',
        'recording_path',
        'transcript',
        'summary',
        'sentiment',
        'outcome',
        'flagged',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration' => 'integer',
            'flagged' => 'boolean',
        ];
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function turns(): HasMany
    {
        return $this->hasMany(CallTurn::class)->orderBy('turn_number');
    }

    public function lead(): HasOne
    {
        return $this->hasOne(Lead::class);
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(Escalation::class);
    }
}
