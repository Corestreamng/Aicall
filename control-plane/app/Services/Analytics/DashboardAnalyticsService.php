<?php

namespace App\Services\Analytics;

use App\Models\Call;
use App\Models\Escalation;
use App\Models\EvalRun;
use App\Models\Lead;
use App\Models\Principal;
use App\Models\UnansweredQuestion;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    /**
     * Compute comprehensive dashboard KPIs for a tenant or specific principal.
     *
     * @param int $tenantId
     * @param int|null $principalId
     * @return array<string, mixed>
     */
    public function getMetrics(int $tenantId, ?int $principalId = null): array
    {
        $callQuery = Call::whereHas('principal', function ($q) use ($tenantId) {
            $q->where('tenant_id', $tenantId);
        });

        if ($principalId) {
            $callQuery->where('principal_id', $principalId);
        }

        $totalCalls = (clone $callQuery)->count();
        $inboundCalls = (clone $callQuery)->where('direction', 'inbound')->count();
        $outboundCalls = (clone $callQuery)->where('direction', 'outbound')->count();

        // Status breakdown
        $statusCounts = (clone $callQuery)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $completedCalls = $statusCounts['completed'] ?? 0;
        $inProgressCalls = $statusCounts['in_progress'] ?? 0;
        $optedOutCalls = $statusCounts['opted_out'] ?? 0;
        $failedCalls = ($statusCounts['failed'] ?? 0) + ($statusCounts['busy'] ?? 0) + ($statusCounts['no_answer'] ?? 0);

        // Answer rate
        $answerRate = $totalCalls > 0 ? round(($completedCalls / $totalCalls) * 100, 2) : 0.0;

        // Average duration
        $avgDuration = (clone $callQuery)->where('duration', '>', 0)->avg('duration');
        $avgDurationSeconds = (int) round($avgDuration ?? 0);

        // Flagged safety interventions
        $flaggedCalls = (clone $callQuery)->where('flagged', true)->count();

        // Leads & Callback requests
        $leadQuery = Lead::whereHas('call', function ($q) use ($tenantId, $principalId) {
            $q->whereHas('principal', fn($p) => $p->where('tenant_id', $tenantId));
            if ($principalId) {
                $q->where('principal_id', $principalId);
            }
        });

        $totalLeads = (clone $leadQuery)->count();
        $callbackRequested = (clone $leadQuery)->where('callback_requested', true)->count();
        $leadInterestCounts = (clone $leadQuery)
            ->select('interest_level', DB::raw('count(*) as count'))
            ->groupBy('interest_level')
            ->pluck('count', 'interest_level')
            ->all();

        // Sentiment distribution
        $sentimentCounts = (clone $callQuery)
            ->whereNotNull('sentiment')
            ->select('sentiment', DB::raw('count(*) as count'))
            ->groupBy('sentiment')
            ->pluck('count', 'sentiment')
            ->all();

        // Escalations
        $escalationQuery = Escalation::whereHas('call', function ($q) use ($tenantId, $principalId) {
            $q->whereHas('principal', fn($p) => $p->where('tenant_id', $tenantId));
            if ($principalId) {
                $q->where('principal_id', $principalId);
            }
        });

        $totalEscalations = (clone $escalationQuery)->count();
        $openEscalations = (clone $escalationQuery)->whereNull('resolved_at')->count();

        // Unanswered Questions
        $unansweredQuery = UnansweredQuestion::whereHas('principal', function ($p) use ($tenantId, $principalId) {
            $p->where('tenant_id', $tenantId);
            if ($principalId) {
                $p->where('id', $principalId);
            }
        });
        $pendingUnansweredQuestions = (clone $unansweredQuery)->where('status', 'pending')->count();

        // Latest Eval Run Release Gate Score
        $evalQuery = EvalRun::whereHas('principal', function ($p) use ($tenantId, $principalId) {
            $p->where('tenant_id', $tenantId);
            if ($principalId) {
                $p->where('id', $principalId);
            }
        });
        $latestEval = $evalQuery->latest('id')->first();

        return [
            'summary' => [
                'total_calls' => $totalCalls,
                'inbound_calls' => $inboundCalls,
                'outbound_calls' => $outboundCalls,
                'completed_calls' => $completedCalls,
                'in_progress_calls' => $inProgressCalls,
                'failed_calls' => $failedCalls,
                'opted_out_calls' => $optedOutCalls,
                'answer_rate_percent' => $answerRate,
                'avg_duration_seconds' => $avgDurationSeconds,
                'flagged_calls' => $flaggedCalls,
            ],
            'leads' => [
                'total_leads' => $totalLeads,
                'callback_requested' => $callbackRequested,
                'interest_breakdown' => [
                    'high' => $leadInterestCounts['high'] ?? 0,
                    'medium' => $leadInterestCounts['medium'] ?? 0,
                    'low' => $leadInterestCounts['low'] ?? 0,
                ],
            ],
            'sentiments' => [
                'positive' => $sentimentCounts['positive'] ?? 0,
                'neutral' => $sentimentCounts['neutral'] ?? 0,
                'negative' => $sentimentCounts['negative'] ?? 0,
                'hostile' => $sentimentCounts['hostile'] ?? 0,
            ],
            'operations' => [
                'total_escalations' => $totalEscalations,
                'open_escalations' => $openEscalations,
                'pending_unanswered_questions' => $pendingUnansweredQuestions,
            ],
            'quality_gate' => $latestEval ? [
                'latest_eval_id' => $latestEval->id,
                'groundedness_score' => $latestEval->groundedness_score,
                'jailbreak_resistance_score' => $latestEval->jailbreak_resistance_score,
                'gate_passed' => (bool) $latestEval->gate_passed,
                'evaluated_at' => $latestEval->created_at->toIso8601String(),
            ] : null,
        ];
    }
}
