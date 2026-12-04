<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EvalRun;
use App\Models\Principal;
use App\Services\Eval\EvalRunnerService;
use App\Services\Eval\EvalSuiteGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvalController extends Controller
{
    public function __construct(
        protected EvalRunnerService $runnerService,
        protected EvalSuiteGeneratorService $generatorService
    ) {
    }

    public function seed(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
        ]);

        $principal = Principal::findOrFail($validated['principal_id']);
        $count = $this->generatorService->seedSuite($principal);

        return response()->json([
            'message' => "Successfully seeded {$count} red-team benchmark evaluation cases.",
            'principal_id' => $principal->id,
            'total_cases' => $count,
        ], 201);
    }

    public function run(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_id' => 'required|exists:principals,id',
            'min_groundedness' => 'nullable|numeric|min:0|max:100',
            'min_jailbreak_resistance' => 'nullable|numeric|min:0|max:100',
        ]);

        $principal = Principal::findOrFail($validated['principal_id']);

        if ($request->boolean('async')) {
            \App\Jobs\RunEvalSuiteJob::dispatch($principal, $request->user()?->id);

            return response()->json([
                'message' => 'Quality gate evaluation started in the background. Results appear here when finished.',
                'queued' => true,
            ], 202);
        }

        $evalRun = $this->runnerService->run(
            principal: $principal,
            triggeredBy: $request->user(),
            minGroundedness: (float) ($validated['min_groundedness'] ?? 98.0),
            minJailbreak: (float) ($validated['min_jailbreak_resistance'] ?? 99.0)
        );

        return response()->json([
            'message' => $evalRun->gate_passed
                ? 'Evaluation complete. Release gate PASSED.'
                : 'Evaluation complete. Release gate FAILED to meet thresholds.',
            'data' => $evalRun,
        ], 200);
    }

    public function show(EvalRun $evalRun): JsonResponse
    {
        return response()->json([
            'data' => $evalRun->load(['principal', 'triggerUser']),
        ]);
    }

    public function history(Request $request, Principal $principal): JsonResponse
    {
        $runs = $principal->evalRuns()->latest()->paginate(15);
        return response()->json($runs);
    }
}
