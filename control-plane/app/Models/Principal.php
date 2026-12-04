<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Principal extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'type', // politician, business
        'name',
        'title_role',
        'summary',
        'tone_style',
        'languages_enabled',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'languages_enabled' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function knowledgeSources(): HasMany
    {
        return $this->hasMany(KnowledgeSource::class);
    }

    public function knowledgeChunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function forbiddenTopics(): HasMany
    {
        return $this->hasMany(ForbiddenTopic::class);
    }

    public function voiceProfiles(): HasMany
    {
        return $this->hasMany(VoiceProfile::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    public function evalCases(): HasMany
    {
        return $this->hasMany(EvalCase::class);
    }

    public function evalRuns(): HasMany
    {
        return $this->hasMany(EvalRun::class);
    }

    public function activeVoiceProfile()
    {
        return $this->hasOne(VoiceProfile::class)->where('status', 'cloned')->latestOfMany();
    }
}
