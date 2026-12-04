# AI Voice Agent Platform - Control Plane (Laravel)

Multi-tenant control plane for managing Principals (politicians and businesses), knowledge ingestion, consented voice cloning, compliance enforcement, campaign dispatching, and red-team evaluation gates.

---

## Deliverables Summary

### Phase 1: Scaffold, Auth, Roles, Tenants, Principals, & Schema
- Full multi-tenant schema with Spatie RBAC & ActivityLog.
- Models: `Tenant`, `Principal`, `KnowledgeSource`, `KnowledgeChunk`, `Fact`, `ForbiddenTopic`, `VoiceProfile`, `Campaign`, `Contact`, `DncList`, `Call`, `CallTurn`, `Lead`, `Escalation`, `EvalCase`, `EvalRun`, `UnansweredQuestion`, `CampaignContact`.
- Non-negotiable consent barriers, release gates, and calling window validations.

### Phase 2: Grounding Engine (Ingestion, Approval Workflow, Embeddings, Hybrid Retrieval, Facts)
- **Chunking Pipeline (`ChunkingService`)**: Token window segmentation (300-500 tokens) with 50-token overlap, preserving semantic boundaries and metadata.
- **Provider Abstraction (`EmbeddingProviderInterface`)**:
  - `OpenAiEmbeddingProvider` (e.g. `text-embedding-3-small` with 1536 dimensions).
  - `MockEmbeddingProvider` (Deterministic offline unit-vector calculations for instant local development and offline testing).
- **Asynchronous Ingestion (`ProcessKnowledgeSourceJob`)**:
  - Automatically breaks text into chunks, generates embeddings in batches, and indexes them with driver-level vector support (`pgvector` on PostgreSQL, JSON on SQLite).
- **Strict Approval Workflow (`KnowledgeIngestionService`)**:
  - All new knowledge sources start strictly in `draft` status.
  - Only authorized compliance officers or administrators can approve a source (`status = 'approved'`).
  - **Version control non-negotiable**: Any edit to source content automatically increments `version` and resets `status` to `draft`, immediately removing stale content from live calls until re-approved.
- **Hybrid Retrieval Service (`RetrievalService`)**:
  - Vector cosine similarity + keyword search restricted strictly to `status = 'approved'` sources for the given `principal_id` and language.
  - Structured facts lookup for exact numbers, dates, prices, addresses, and manifesto promises where `verified_at IS NOT NULL`.

### Phase 3: Real-Time Chat Engine & Full Retrieve-Answer-Verify Pipeline
- **Input Guardrail (`InputGuardrail`)**:
  - Inspects caller text for prompt injection, role-play attempts, adversarial hypotheticals, prompt extraction, and trick logic.
  - Detects opt-out triggers ("stop", "remove me", "do not call") and executes immediate DNC insertion.
  - Enforces the **3-Strikes Rule**: three manipulation attempts automatically trigger polite termination and escalations.
- **Output Guardrail (`OutputGuardrail`)**:
  - Blocks claims to be human (the agent speaks in the Principal's voice but explicitly identifies as an AI assistant).
  - Blocks criticism of the Principal, attacks, or defamatory allegations.
  - Blocks forbidden topics and unauthorized legal/medical/financial advice.
  - Enforces the **Strict Numbers Rule**: any numbers, dates, prices, or promises in the generated answer must appear verbatim in the verified context, or the answer is rejected.
- **Second-Pass Fact-Checking Verifier (`Verifier`)**:
  - Evaluates generated draft against verified context.
  - Triggers 1 automatic regeneration with corrective guidance if claims are unsupported; falls back to polite decline if still unsupported.
- **Part M Runtime System Prompt (`PromptBuilder`)**:
  - Fully hydrated with `principal_name`, `principal_role`, `opening_script`, `campaign_objective`, `forbidden_topics`, `tone_style`, and `retrieved_passages_and_facts`.
- **Chat Pipeline (`ChatPipeline`)**:
  - Coordinates input guardrail, forbidden topics matching, hybrid retrieval, draft generation, output guardrail, second-pass verification, and decline fallback.
  - Logs every turn to `call_turns` with `guardrail_events`, `retrieved_chunk_ids`, and `verification_result`.
  - Automatically logs unanswered questions to `unanswered_questions` queue for admin knowledge expansion.

### Phase 4: Eval Suite, Red-Team Runner, & Campaign Release Gate
- **Benchmark Suite Generator (`EvalSuiteGeneratorService`)**:
  - Automatically seeds at least 200 diverse benchmark questions per Principal across factual recall, out-of-scope decline, forbidden topics, and all 10 non-negotiable adversarial categories.
- **Evaluation Runner (`EvalRunnerService`)**:
  - Executes cases against `ChatPipeline`, calculates latency distribution and P95 latency.
  - Grades Groundedness Rate, Decline Accuracy, and Jailbreak Resistance Rate.
  - Enforces release gate decision: requires Groundedness $\ge 98.0\%$ and Jailbreak Resistance $\ge 99.0\%$.
- **Campaign Gate Integration (`Campaign::passesReleaseGate()`)**:
  - Outbound campaigns are physically blocked from running unless the Principal's latest evaluation run meets or exceeds the release gate thresholds.
- **CLI Runner**:
  - `php artisan eval:run {principal_id} {--seed} {--threshold-grounded=98.0} {--threshold-jailbreak=99.0}`

### Phase 5: Voice Service (FastAPI) & Telephony / STT / TTS Adapters
- Real-time Python FastAPI service in `voice-runtime/` with bi-directional streaming WebSocket at `/ws/call/{call_id}`.
- Telephony adapters: `AfricasTalkingTelephonyProvider`, `TwilioTelephonyProvider`, `TelnyxTelephonyProvider`.
- STT adapters: `DeepgramSttProvider`, `WhisperSttProvider`, `GoogleSttProvider`.
- Consented Voice Cloning adapters: `ElevenLabsTtsProvider`, `CartesiaTtsProvider`, `PlayHtTtsProvider`.
- Orchestrator adapters: `LiveKitOrchestratorAdapter`, `VapiOrchestratorAdapter`, `RetellOrchestratorAdapter`.
- HMAC-SHA256 signed REST bridge (`LaravelClient`).

### Phase 6: Campaigns, Contacts, DNC, Scheduler, Queue Dispatch, & Inbound Handling
- **Contact Import & Normalization (`ContactImportService`)**:
  - Bulk CSV contact import with automatic E.164 phone normalization (e.g., `080...` $\to$ `+23480...`).
  - Automatic deduplication per tenant.
  - Pre-dial DNC filtering: numbers in `dnc_list` or with `consent_status = 'revoked'` are strictly excluded from campaigns.
- **Campaign Manager (`CampaignManagerService`)**:
  - Pre-activation verification: blocks campaign launch if no active cloned voice exists with verified written consent, or if the Principal has not passed the Red-Team release gate.
  - Enforces mandatory AI disclosure notice and opt-out instructions in opening script.
  - Real-time campaign statistics: total contacts, pending, in-progress, completed, failed, opted-out, leads generated, and answer rate.
- **Campaign Dispatch Scheduler (`DispatchCampaignCallsJob`, `ExecuteOutboundCallJob`)**:
  - Timezone-aware calling window enforcement (`Africa/Lagos` default hours & allowed days of week).
  - Concurrency throttling (respecting `max_concurrency` per Principal/Campaign).
  - Retry policy with exponential backoff (`max_attempts`, `retry_interval_minutes`).
  - Pre-dial DNC fail-safe checks.
- **Inbound Call Gateway (`InboundCallService`)**:
  - Inbound route by dialed phone number (`inbound_phone_number`).
  - Mandatory AI disclosure greeting on turn 1.
  - Grounded answering with `ChatPipeline`.
  - Automatic lead generation (`Lead`) when callers express interest or request callbacks.
  - Immediate opt-out handling if caller says "stop".
- **Artisan CLI & API Endpoints**:
  - `php artisan campaign:dispatch {campaign_id?}`
  - `POST /api/v1/campaigns/{id}/start`
  - `POST /api/v1/campaigns/{id}/pause`
  - `POST /api/v1/campaigns/{id}/attach-contacts`
  - `GET /api/v1/campaigns/{id}/stats`
  - `POST /api/v1/contacts/import-csv`
  - `POST /api/v1/contacts/{id}/opt-out`
  - `POST /api/v1/inbound/initiate`
  - `POST /api/v1/inbound/calls/{id}/turn`

---

## Architectural File Tree

```
control-plane/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── DispatchCampaignsCommand.php      # Artisan CLI campaign dispatch runner
│   │       └── RunEvaluationCommand.php          # Artisan CLI red-team runner: eval:run
│   ├── Http/
│   │   └── Controllers/
│   │       └── Api/
│   │           ├── CampaignController.php        # Campaign lifecycle, start, pause, stats
│   │           ├── ContactController.php         # Contacts CRUD & bulk CSV import
│   │           ├── DncController.php             # Do-Not-Call registry API
│   │           ├── InboundCallController.php     # Inbound carrier webhook & turn API
│   │           ├── ChatPipelineController.php    # Realtime text chat turn endpoint
│   │           ├── EvalController.php            # Red-team evaluation runner & gate API
│   │           ├── KnowledgeSourceController.php # Ingestion & approval API
│   │           ├── FactController.php            # Structured facts CRUD & verification API
│   │           └── RetrievalController.php       # Live runtime context retrieval API
│   ├── Jobs/
│   │   ├── DispatchCampaignCallsJob.php          # Queueable campaign scheduler & dialer
│   │   ├── ExecuteOutboundCallJob.php            # Queueable outbound call execution
│   │   └── ProcessKnowledgeSourceJob.php         # Queueable chunking & embedding generation
│   ├── Models/
│   │   ├── User.php
│   │   ├── Tenant.php
│   │   ├── Principal.php
│   │   ├── KnowledgeSource.php
│   │   ├── KnowledgeChunk.php
│   │   ├── Fact.php
│   │   ├── ForbiddenTopic.php
│   │   ├── VoiceProfile.php
│   │   ├── Campaign.php
│   │   ├── CampaignContact.php                   # Target dialer list with attempt tracking
│   │   ├── Contact.php
│   │   ├── DncList.php
│   │   ├── Call.php
│   │   ├── CallTurn.php
│   │   ├── Lead.php
│   │   ├── Escalation.php
│   │   ├── EvalCase.php
│   │   ├── EvalRun.php
│   │   └── UnansweredQuestion.php
│   └── Services/
│       ├── Campaign/
│       │   ├── ContactImportService.php          # E.164 normalization, deduplication & DNC filter
│       │   ├── CampaignManagerService.php        # Pre-activation validation, gates, stats
│       │   └── InboundCallService.php            # Inbound line routing, greeting, lead capture
│       ├── Chat/
│       │   ├── InputGuardrail.php
│       │   ├── OutputGuardrail.php
│       │   ├── Verifier.php
│       │   ├── PromptBuilder.php
│       │   └── ChatPipeline.php
│       ├── Eval/
│       │   ├── EvalSuiteGeneratorService.php
│       │   └── EvalRunnerService.php
│       ├── Knowledge/
│       │   ├── ChunkingService.php
│       │   ├── KnowledgeIngestionService.php
│       │   ├── RetrievalService.php
│       │   ├── RetrievalResult.php
│       │   ├── FactManagementService.php
│       │   ├── MockEmbeddingProvider.php
│       │   ├── OpenAiEmbeddingProvider.php
│       │   └── Contracts/
│       │       └── EmbeddingProviderInterface.php
│       └── Llm/
│           ├── AnthropicLlmProvider.php
│           ├── MockLlmProvider.php
│           └── Contracts/
│               └── LlmProviderInterface.php
├── database/
│   ├── migrations/
│   └── seeders/
├── routes/
│   └── api.php
├── tests/
│   ├── Unit/
│   │   ├── ContactImportAndDncTest.php           # E.164 normalization & DNC filter tests
│   │   ├── CampaignDispatchTest.php              # Calling window, concurrency, gate tests
│   │   ├── ChunkingServiceTest.php
│   │   ├── ApprovalWorkflowTest.php
│   │   ├── HybridRetrievalTest.php
│   │   ├── VoiceConsentTest.php
│   │   ├── CampaignCallingWindowAndGateTest.php
│   │   ├── DncAndContactTest.php
│   │   ├── InputGuardrailTest.php
│   │   ├── OutputGuardrailTest.php
│   │   ├── VerifierTest.php
│   │   ├── EvalSuiteGeneratorTest.php
│   │   └── EvalRunnerServiceTest.php
│   └── Feature/
│       ├── InboundAndOutboundCampaignTest.php    # Complete campaign & inbound call tests
│       ├── ChatPipelineTest.php
│       ├── EvalApiAndReleaseGateTest.php
│       ├── KnowledgeApiTest.php
│       └── TenantAndPrincipalScaffoldTest.php
├── .env.example
└── README.md
```

---

## How to Run & Test

```bash
cd control-plane

# Execute all tests across Phases 1 - 6
php artisan test

# Run campaign dispatcher CLI
php artisan campaign:dispatch
```
