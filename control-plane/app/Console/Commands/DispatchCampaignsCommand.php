<?php

namespace App\Console\Commands;

use App\Jobs\DispatchCampaignCallsJob;
use App\Models\Campaign;
use Illuminate\Console\Command;

class DispatchCampaignsCommand extends Command
{
    protected $signature = 'campaign:dispatch {campaign_id? : Specific campaign ID to run}';
    protected $description = 'Dispatch pending calls for active campaigns within their permitted calling window';

    public function handle(): int
    {
        $campaignId = $this->argument('campaign_id');

        $query = Campaign::where('status', 'running');
        if ($campaignId) {
            $query->where('id', (int) $campaignId);
        }

        $campaigns = $query->get();

        if ($campaigns->isEmpty()) {
            $this->info("No running campaigns found eligible for dispatch.");
            return self::SUCCESS;
        }

        foreach ($campaigns as $campaign) {
            if (!$campaign->isWithinCallingWindow()) {
                $this->warn("Campaign #{$campaign->id} ('{$campaign->name}') is outside its calling window. Skipped.");
                continue;
            }

            $this->info("Dispatching call batch for Campaign #{$campaign->id} ('{$campaign->name}')...");
            DispatchCampaignCallsJob::dispatchSync($campaign);
        }

        $this->info("Campaign dispatch loop complete.");
        return self::SUCCESS;
    }
}
