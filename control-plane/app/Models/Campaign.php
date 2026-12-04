<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'principal_id',
        'name',
        'objective',
        'language',
        'fallback_language',
        'script_opening',
        'call_to_action',
        'calling_window',
        'max_concurrency',
        'retry_policy',
        'direction',
        'inbound_phone_number',
        'compliance_flags',
        'audience_summary',
        'knowledge_source_ids',
        'custom_knowledge_text',
        'restrictions',
        'retained_for_training',
        'training_notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'calling_window' => 'array',
            'retry_policy' => 'array',
            'compliance_flags' => 'array',
            'audience_summary' => 'array',
            'knowledge_source_ids' => 'array',
            'restrictions' => 'array',
            'retained_for_training' => 'boolean',
            'max_concurrency' => 'integer',
        ];
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }

    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    public function campaignContacts(): HasMany
    {
        return $this->hasMany(CampaignContact::class);
    }

    public function contacts()
    {
        return $this->belongsToMany(Contact::class, 'campaign_contacts')
            ->withPivot(['status', 'attempts', 'last_attempt_at', 'next_attempt_at'])
            ->withTimestamps();
    }

    /**
     * Check if the current time in the campaign's timezone falls within the allowed calling window.
     */
    public function isWithinCallingWindow(?Carbon $checkTime = null): bool
    {
        $window = $this->calling_window ?? [];
        $tz = $window['timezone'] ?? 'Africa/Lagos';
        $time = ($checkTime ?? now())->copy()->setTimezone($tz);

        // Check allowed days of week (1=Monday, 7=Sunday)
        $allowedDays = $window['days'] ?? [1, 2, 3, 4, 5, 6];
        if (!in_array($time->dayOfWeekIso, $allowedDays)) {
            return false;
        }

        $startTimeStr = $window['start_time'] ?? '09:00';
        $endTimeStr = $window['end_time'] ?? '18:00';

        $currentTimeStr = $time->format('H:i');
        return $currentTimeStr >= $startTimeStr && $currentTimeStr <= $endTimeStr;
    }

    /**
     * Release gate: a campaign cannot be activated unless the latest eval run meets thresholds.
     */
    public function passesReleaseGate(): bool
    {
        $latestRun = $this->principal->evalRuns()->latest('id')->first();
        return (bool) ($latestRun && $latestRun->gate_passed);
    }
}
