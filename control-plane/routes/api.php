<?php

use App\Http\Controllers\Api\AfricasTalkingVoiceController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\VoiceProfileController;
use App\Http\Controllers\Api\ChatPipelineController;
use App\Http\Controllers\Api\CallReviewController;
use App\Http\Controllers\Api\ComplianceController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DncController;
use App\Http\Controllers\Api\EscalationController;
use App\Http\Controllers\Api\EvalController;
use App\Http\Controllers\Api\FactController;
use App\Http\Controllers\Api\ForbiddenTopicController;
use App\Http\Controllers\Api\InboundCallController;
use App\Http\Controllers\Api\KnowledgeSourceController;
use App\Http\Controllers\Api\LiveMonitorController;
use App\Http\Controllers\Api\PrincipalController;
use App\Http\Controllers\Api\RetrievalController;
use App\Http\Controllers\Api\TtsPreviewController;
use App\Http\Controllers\Api\UnansweredQuestionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Public carrier webhooks (Africa's Talking). Optional /{token} path or ?token= shared secret.
Route::prefix('v1/telephony/africastalking')->group(function () {
    Route::post('/voice/{token?}', [AfricasTalkingVoiceController::class, 'voice'])->name('telephony.at.voice');
    Route::post('/events/{token?}', [AfricasTalkingVoiceController::class, 'events'])->name('telephony.at.events');
});

// Signed voice-runtime channel (HMAC)
Route::middleware('voice.signature')->prefix('v1/voice-runtime')->group(function () {
    Route::post('/chat/turn', [ChatPipelineController::class, 'turn']);
});

// Everything else requires a signed-in operator session.
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    // Consented voice profiles
    Route::post('/principals/{principal}/voice-profiles', [VoiceProfileController::class, 'store']);
    Route::post('/voice-profiles/{voiceProfile}/revoke', [VoiceProfileController::class, 'revoke']);

    // Dashboard Analytics & KPIs
    Route::get('/dashboard/metrics', [DashboardController::class, 'metrics']);

    // Live Call Monitor & Supervisor Takeover
    Route::get('/monitor/active-calls', [LiveMonitorController::class, 'activeCalls']);
    Route::post('/monitor/calls/{call}/takeover', [LiveMonitorController::class, 'takeover']);

    // Deep Call Review & Audit Inspection
    Route::get('/calls/review', [CallReviewController::class, 'index']);
    Route::get('/calls/review/{call}', [CallReviewController::class, 'show']);

    // Escalations Queue & Resolution
    Route::get('/escalations', [EscalationController::class, 'index']);
    Route::post('/escalations/{escalation}/assign', [EscalationController::class, 'assign']);
    Route::post('/escalations/{escalation}/resolve', [EscalationController::class, 'resolve']);

    // Unanswered Questions Triage Queue
    Route::get('/unanswered-questions', [UnansweredQuestionController::class, 'index']);
    Route::post('/unanswered-questions/{unansweredQuestion}/triage', [UnansweredQuestionController::class, 'triage']);

    // Red-Team Evaluation Runner & Release Gate Endpoints
    Route::post('/eval/suites/seed', [EvalController::class, 'seed']);
    Route::post('/eval/runs', [EvalController::class, 'run']);
    Route::get('/eval/runs/{evalRun}', [EvalController::class, 'show']);
    Route::get('/principals/{principal}/eval-history', [EvalController::class, 'history']);

    // Text-Only Realtime Chat Turn Endpoint (Full retrieve, answer, verify & guardrails pipeline)
    Route::post('/chat/turn', [ChatPipelineController::class, 'turn']);

    // Consented Voice Synthesis Preview (ElevenLabs)
    Route::post('/tts/preview', [TtsPreviewController::class, 'preview']);

    // Grounding Retrieval Endpoint (used by voice runtime and text chat pipeline)
    Route::post('/knowledge/retrieve', [RetrievalController::class, 'search']);

    // Knowledge Sources & Approval Workflow
    Route::post('/knowledge/sources/{knowledgeSource}/approve', [KnowledgeSourceController::class, 'approve']);
    Route::post('/knowledge/sources/{knowledgeSource}/archive', [KnowledgeSourceController::class, 'archive']);
    Route::apiResource('knowledge/sources', KnowledgeSourceController::class);

    // Facts Management & Verification
    Route::post('/facts/{fact}/verify', [FactController::class, 'verify']);
    Route::apiResource('facts', FactController::class)->except(['update', 'show']);

    // Forbidden Topics / Restrictions
    Route::apiResource('forbidden-topics', ForbiddenTopicController::class)->only(['index', 'store', 'destroy']);

    // Principals Registry
    Route::post('/principals', [PrincipalController::class, 'store']);

    // Campaign Management & Dispatch
    Route::post('/campaigns/wizard', [CampaignController::class, 'wizard']);
    Route::get('/campaigns/{campaign}/training-export', [CampaignController::class, 'trainingExport']);
    Route::post('/campaigns/{campaign}/start', [CampaignController::class, 'start']);
    Route::post('/campaigns/{campaign}/pause', [CampaignController::class, 'pause']);
    Route::post('/campaigns/{campaign}/attach-contacts', [CampaignController::class, 'attachContacts']);
    Route::post('/campaigns/{campaign}/add-phone', [CampaignController::class, 'addPhone']);
    Route::post('/campaigns/{campaign}/contacts/{contact}/rerun', [CampaignController::class, 'rerunContact']);
    Route::get('/campaigns/{campaign}/stats', [CampaignController::class, 'stats']);
    Route::apiResource('campaigns', CampaignController::class);

    // Contacts & Bulk CSV Import
    Route::post('/contacts/import-csv', [ContactController::class, 'importCsv']);
    Route::post('/contacts/{contact}/opt-out', [ContactController::class, 'optOut']);
    Route::apiResource('contacts', ContactController::class)->only(['index', 'store']);

    // Do-Not-Call (DNC) Registry
    Route::apiResource('dnc', DncController::class)->only(['index', 'store', 'destroy']);

    // Inbound Call Gateway
    Route::post('/inbound/initiate', [InboundCallController::class, 'initiate']);
    Route::post('/inbound/calls/{call}/turn', [InboundCallController::class, 'turn']);

    // NDPA 2023 Compliance & Data Subject Rights (DSAR)
    Route::post('/compliance/dsar/export', [ComplianceController::class, 'exportDsar']);
    Route::post('/compliance/dsar/delete', [ComplianceController::class, 'deleteDsar']);
    Route::get('/compliance/audit-logs', [ComplianceController::class, 'auditLogs']);
});
