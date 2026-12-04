<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DncList extends Model
{
    use HasFactory;

    protected $table = 'dnc_list';

    protected $fillable = [
        'tenant_id',
        'phone',
        'reason',
        'added_at',
    ];

    protected function casts(): array
    {
        return [
            'added_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public static function isBlocked(int $tenantId, string $phone): bool
    {
        return static::where('tenant_id', $tenantId)
            ->where('phone', $phone)
            ->exists();
    }
}
