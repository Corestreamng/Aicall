<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class VoiceProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'principal_id',
        'provider', // elevenlabs, cartesia, playht
        'provider_voice_id',
        'sample_files',
        'consent_document_path',
        'consent_signed_by',
        'consent_signed_at',
        'consent_verified_by',
        'consent_verified_at',
        'consent_hash',
        'watermark_salt',
        'status', // pending_verification, verified, cloned, revoked, rejected
        'language_settings',
        'audit_metadata',
    ];

    protected function casts(): array
    {
        return [
            'sample_files' => 'array',
            'consent_signed_at' => 'datetime',
            'consent_verified_at' => 'datetime',
            'language_settings' => 'array',
            'audit_metadata' => 'array',
        ];
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consent_verified_by');
    }

    /**
     * Cloning is strictly blocked unless all consent fields are present and verified.
     */
    public function hasValidConsent(): bool
    {
        return !empty($this->consent_document_path)
            && !empty($this->consent_signed_by)
            && !empty($this->consent_signed_at)
            && !empty($this->consent_verified_by)
            && !empty($this->consent_verified_at)
            && in_array($this->status, ['verified', 'cloned']);
    }

    public function canClone(): bool
    {
        return $this->hasValidConsent();
    }

    public function revokeConsent(string $reason = 'manual_revocation'): void
    {
        $this->update([
            'status' => 'revoked',
            'audit_metadata' => array_merge($this->audit_metadata ?? [], [
                'revoked_at' => now()->toIso8601String(),
                'revocation_reason' => $reason,
            ]),
        ]);

        // Revoking consent immediately disables campaigns for this principal that rely on voice
        $this->principal->campaigns()->where('status', 'running')->update(['status' => 'paused']);
    }
}
