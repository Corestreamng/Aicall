<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\CampaignContact;
use App\Models\DncList;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DispatchCampaignCallsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Campaign $campaign)
    {
    }

    public function handle(): void
    {
        if ($this->campaign->status !== 'running') {
            Log::info("Campaign #{$this->campaign->id} is not running (status: {$this->campaign->status}). Dispatch halted.");
            return;
        }

        // 1. Enforce Calling Window (Timezone-aware)
        if (!$this->campaign->isWithinCallingWindow()) {
            Log::info("Campaign #{$this->campaign->id} is outside allowed calling window. Pausing dispatch until next window.");
            return;
        }

        // 2. Concurrency Throttling
        $activeCalls = $this->campaign->calls()
            ->whereIn('status', ['queued', 'ringing', 'in_progress'])
            ->count();

        $maxConcurrency = $this->campaign->max_concurrency ?? 5;
        $availableSlots = max(0, $maxConcurrency - $activeCalls);

        if ($availableSlots <= 0) {
            Log::info("Campaign #{$this->campaign->id} is at max concurrency ({$activeCalls}/{$maxConcurrency}).");
            return;
        }

        // 3. Fetch Eligible Contacts
        $retryPolicy = $this->campaign->retry_policy ?? [];
        $maxAttempts = $retryPolicy['max_attempts'] ?? 3;

        $eligibleQuery = $this->campaign->campaignContacts()
            ->with('contact')
            ->where(function ($q) use ($maxAttempts) {
                $q->where('status', 'pending')
                    ->orWhere(function ($sub) use ($maxAttempts) {
                        $sub->whereIn('status', ['failed', 'busy', 'no_answer'])
                            ->where('attempts', '<', $maxAttempts)
                            ->where(function ($dateQuery) {
                                $dateQuery->whereNull('next_attempt_at')
                                    ->orWhere('next_attempt_at', '<=', now());
                            });
                    });
            })
            ->take($availableSlots);

        $eligibleCampaignContacts = $eligibleQuery->get();

        if ($eligibleCampaignContacts->isEmpty()) {
            // Check if all contacts completed
            $remaining = $this->campaign->campaignContacts()
                ->whereIn('status', ['pending', 'queued', 'in_progress'])
                ->count();
            if ($remaining === 0) {
                $this->campaign->update(['status' => 'completed']);
                Log::info("Campaign #{$this->campaign->id} has completed all contact dispatches.");
            }
            return;
        }

        // 4. Pre-Dial DNC verification and dispatch
        $tenantId = $this->campaign->principal->tenant_id;
        $dncNumbers = DncList::where('tenant_id', $tenantId)
            ->pluck('phone')
            ->flip()
            ->all();

        foreach ($eligibleCampaignContacts as $item) {
            $contact = $item->contact;

            // Strict DNC fail-safe
            if (isset($dncNumbers[$contact->phone]) || $contact->isOptedOut()) {
                $item->update(['status' => 'opted_out']);
                continue;
            }

            $item->update([
                'status' => 'queued',
                'attempts' => $item->attempts + 1,
                'last_attempt_at' => now(),
            ]);

            ExecuteOutboundCallJob::dispatch($this->campaign, $contact, $item);
        }
    }
}
