<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'phone',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function approvedSources(): HasMany
    {
        return $this->hasMany(KnowledgeSource::class, 'approved_by');
    }

    public function verifiedFacts(): HasMany
    {
        return $this->hasMany(Fact::class, 'verified_by');
    }

    public function verifiedVoiceProfiles(): HasMany
    {
        return $this->hasMany(VoiceProfile::class, 'consent_verified_by');
    }

    public function assignedEscalations(): HasMany
    {
        return $this->hasMany(Escalation::class, 'assigned_to');
    }
}
