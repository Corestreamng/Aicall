<?php

namespace App\Jobs;

use App\Models\Principal;
use App\Models\User;
use App\Services\Eval\EvalRunnerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Runs the full red-team release-gate suite against the live AI model in the background. */
class RunEvalSuiteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    public function __construct(public Principal $principal, public ?int $userId = null)
    {
    }

    public function handle(EvalRunnerService $runner): void
    {
        $runner->run(
            principal: $this->principal,
            triggeredBy: $this->userId ? User::find($this->userId) : null
        );
    }
}
