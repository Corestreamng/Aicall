<?php

namespace Tests\Unit;

use App\Models\Call;
use App\Models\CallTurn;
use App\Models\Escalation;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\UnansweredQuestion;
use App\Models\User;
use App\Services\Analytics\CallReviewService;
use App\Services\Analytics\EscalationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EscalationAndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_review_formats_dialogue_citations_and_guardrails(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'review-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Senator Danjuma',
            'title_role' => 'Senator',
            'summary' => 'Legislative development',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $source = KnowledgeSource::create([
            'principal_id' => $principal->id,
            'type' => 'document',
            'title' => 'Water Borehole Project',
            'raw_content' => 'The senator constructed 50 solar boreholes in rural districts.',
            'status' => 'approved',
            'version' => 1,
        ]);

        $chunk = KnowledgeChunk::create([
            'source_id' => $source->id,
            'principal_id' => $principal->id,
            'content' => '50 solar boreholes in rural districts.',
            'language' => 'en',
        ]);

        $call = Call::create([
            'principal_id' => $principal->id,
            'direction' => 'inbound',
            'caller_phone' => '+2348011112222',
            'callee_phone' => '+2348000000000',
            'status' => 'completed',
            'duration' => 60,
            'recording_path' => 's3://recordings/call_123.mp3',
        ]);

        CallTurn::create([
            'call_id' => $call->id,
            'turn_number' => 1,
            'speaker' => 'caller',
            'text' => 'How many boreholes were built?',
        ]);

        CallTurn::create([
            'call_id' => $call->id,
            'turn_number' => 2,
            'speaker' => 'agent',
            'text' => 'The senator constructed 50 solar boreholes in rural districts.',
            'retrieved_chunk_ids' => ["chunk:{$chunk->id}"],
            'verification_result' => ['supported' => true, 'unsupported_claims' => []],
        ]);

        $service = new CallReviewService();
        $audit = $service->getCallAuditReview($call);

        $this->assertEquals($call->id, $audit['call_id']);
        $this->assertEquals('s3://recordings/call_123.mp3', $audit['recording_path']);
        $this->assertCount(2, $audit['turns']);
        $this->assertEquals('agent', $audit['turns'][1]['speaker']);
        $this->assertNotEmpty($audit['turns'][1]['citations']);
        $this->assertEquals('Water Borehole Project', $audit['turns'][1]['citations'][0]['source_title']);
        $this->assertTrue($audit['turns'][1]['verification_result']['supported']);
    }

    public function test_escalation_assignment_and_resolution_workflow(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'escalate-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'business',
            'name' => 'SolarPay',
            'title_role' => 'Provider',
            'summary' => 'Clean energy',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $call = Call::create([
            'principal_id' => $principal->id,
            'direction' => 'inbound',
            'caller_phone' => '+2348099991111',
            'callee_phone' => '+2348000000000',
            'status' => 'completed',
        ]);

        $escalation = Escalation::create([
            'call_id' => $call->id,
            'reason' => 'Customer requested urgent human supervisor callback',
        ]);

        $operator = User::create([
            'name' => 'Senior Agent Tunde',
            'email' => 'tunde@support.test',
            'password' => bcrypt('password'),
        ]);

        $service = new EscalationService();

        // 1. Assign
        $assigned = $service->assign($escalation, $operator);
        $this->assertEquals($operator->id, $assigned->assigned_to);
        $this->assertFalse($assigned->isResolved());

        // 2. Resolve
        $resolved = $service->resolve($assigned, 'Spoke with customer and resolved inverter issue.', $operator);
        $this->assertTrue($resolved->isResolved());
        $this->assertNotNull($resolved->resolved_at);
        $this->assertEquals('Spoke with customer and resolved inverter issue.', $resolved->resolution_notes);
    }

    public function test_unanswered_question_triage(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'unanswered-tenant']);
        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Senator Danjuma',
            'title_role' => 'Senator',
            'summary' => 'Legislative development',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        $question = UnansweredQuestion::create([
            'principal_id' => $principal->id,
            'question' => 'Will the solar borehole have water filtration tanks?',
            'caller_phone' => '+2348012345678',
            'status' => 'pending',
        ]);

        $service = new EscalationService();
        $triaged = $service->triageUnansweredQuestion(
            $question,
            'addressed',
            'Added fact regarding filtration tanks to knowledge base.'
        );

        $this->assertEquals('addressed', $triaged->status);
        $this->assertEquals('Added fact regarding filtration tanks to knowledge base.', $triaged->admin_notes);
    }
}
