<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'phone',
        'preferred_language',
        'lga',
        'ward',
        'state',
        'source',
        'tags',
        'lawful_basis',
        'consent_status', // granted, pending, revoked
        'opted_out_at',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'opted_out_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function isOptedOut(): bool
    {
        if ($this->opted_out_at !== null || $this->consent_status === 'revoked') {
            return true;
        }

        return DncList::where('tenant_id', $this->tenant_id)
            ->where('phone', $this->phone)
            ->exists();
    }

    public function optOut(string $reason = 'caller_opt_out'): void
    {
        $this->update([
            'consent_status' => 'revoked',
            'opted_out_at' => now(),
        ]);

        DncList::firstOrCreate(
            ['tenant_id' => $this->tenant_id, 'phone' => $this->phone],
            ['reason' => $reason, 'added_at' => now()]
        );
    }
}
