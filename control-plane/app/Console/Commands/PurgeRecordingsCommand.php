<?php

namespace App\Console\Commands;

use App\Services\Compliance\ComplianceService;
use Illuminate\Console\Command;

class PurgeRecordingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'compliance:purge-recordings 
                            {--days= : The number of days after which recordings are purged (default from config)}
                            {--tenant= : Optional tenant ID to scope the purge}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enforce NDPA data minimization policy by permanently deleting expired call audio recordings';

    /**
     * Execute the console command.
     */
    public function handle(ComplianceService $complianceService): int
    {
        $days = $this->option('days') ? (int) $this->option('days') : null;
        $tenantId = $this->option('tenant') ? (int) $this->option('tenant') : null;

        $retentionDays = $days ?? (int) config('compliance.recording_retention_days', 90);

        $this->info("Scanning for call recordings older than {$retentionDays} days...");

        $purged = $complianceService->purgeExpiredRecordings($retentionDays, $tenantId);

        $this->info("Purge completed successfully. Total recordings removed: {$purged}");

        return Command::SUCCESS;
    }
}
