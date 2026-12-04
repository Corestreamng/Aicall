<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'call_id',
        'contact_id',
        'interest_level', // high, medium, low, none
        'callback_requested',
        'callback_scheduled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'callback_requested' => 'boolean',
            'callback_scheduled_at' => 'datetime',
        ];
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}
