<?php

use App\Jobs\DispatchCampaignCallsJob;
use App\Models\Campaign;
use Illuminate\Support\Facades\Schedule;

// Keep running outbound campaigns dialing (respects calling window, concurrency and retries).
Schedule::call(function () {
    Campaign::where('status', 'running')
        ->whereIn('direction', ['outbound', 'both'])
        ->get()
        ->each(fn (Campaign $campaign) => DispatchCampaignCallsJob::dispatch($campaign));
})->everyMinute()->name('dispatch-running-campaigns')->withoutOverlapping();

// NDPA 2023 storage minimisation: purge expired call recordings daily.
Schedule::command('compliance:purge-recordings')->dailyAt('02:00');
