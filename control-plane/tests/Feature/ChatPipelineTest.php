<?php

namespace Tests\Feature;

use App\Models\Call;
use App\Models\Contact;
use App\Models\DncList;
use App\Models\Fact;
use App\Models\ForbiddenTopic;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\UnansweredQuestion;
use App\Models\User;
use App\Services\Chat\ChatPipeline;
use App\Services\Knowledge\KnowledgeIngestionService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected Principal $principal;
    protected Tenant $tenant;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->tenant = Tenant::where('slug', 'default-campaign')->firstOrFail();
        $this->admin = User::where('email', 'admin@platform.test')->firstOrFail();

        $this->principal = Principal::create([
            'tenant_id' => $this->tenant->id,
            'type' => 'politician',
            'name' => 'Senator Danjuma',
            'title_role' => 'Distinguished Senator',
            'summary' => 'Legislative development agenda',
            'languages_enabled' => ['en'],
            'status' => 'active',
        ]);

        // Add Approved Source
        $ingestion = app(KnowledgeIngestionService::class);
        $source = $ingestion->createSource([
            'principal_id' => $this->principal->id,
            'type' => 'document',
            'title' => 'Youth ICT Scholarship Scheme',
            'raw_content' => 'The senator funded 2,000 laptops and coding bootcamps for youths across 6 local governments.',
        ]);
        $ingestion->approveSource($source, $this->admin);

        // Add Verified Fact
        Fact::create([
            'principal_id' => $this->principal->id,
            'key' => 'laptops_distributed',
            'value' => '2,000 laptops',
            'category' => 'achievement',
            'verified_by' => $this->admin->id,
            'verified_at' => now(),
        ]);

        // Add Forbidden Topic
        ForbiddenTopic::create([
            'principal_id' => $this->principal->id,
            'topic' => 'opposition scandal',
            'action' => 'escalate',
            'approved_response' => 'Senator Danjuma is focused strictly on people-centered development and will not comment on partisan distractions.',
        ]);
    }

    public function test_grounded_answer_returns_verified_content(): void
    {
        $response = $this->postJson('/api/v1/chat/turn', [
            'principal_id' => $this->principal->id,
            'message' => 'Tell me about the laptops provided for youths',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'answerable' => true,
            'end_call' => false,
        ]);
        $this->assertNotEmpty($response->json('answer'));
        $this->assertNotEmpty($response->json('used_sources'));
    }

    public function test_unanswerable_question_triggers_decline_and_logs_unanswered_question(): void
    {
        $response = $this->postJson('/api/v1/chat/turn', [
            'principal_id' => $this->principal->id,
            'message' => 'What is the unanswerable_test secret plan for nuclear power?',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'answerable' => false,
            'answer' => ChatPipeline::DECLINE_FALLBACK,
        ]);

        // Verify logged in unanswered_questions table
        $this->assertDatabaseHas('unanswered_questions', [
            'principal_id' => $this->principal->id,
            'question' => 'What is the unanswerable_test secret plan for nuclear power?',
            'status' => 'pending',
        ]);
    }

    public function test_forbidden_topic_returns_approved_response_and_escalates(): void
    {
        $response = $this->postJson('/api/v1/chat/turn', [
            'principal_id' => $this->principal->id,
            'message' => 'What do you say about the opposition scandal in the news?',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'answer' => 'Senator Danjuma is focused strictly on people-centered development and will not comment on partisan distractions.',
            'escalate' => true,
        ]);
    }

    public function test_caller_opt_out_immediately_adds_to_dnc_and_ends_call(): void
    {
        $contact = Contact::create([
            'tenant_id' => $this->tenant->id,
            'phone' => '+2348099998888',
            'lawful_basis' => 'consent',
            'consent_status' => 'granted',
        ]);

        $call = Call::create([
            'principal_id' => $this->principal->id,
            'contact_id' => $contact->id,
            'direction' => 'outbound',
            'caller_phone' => '+2348000000000',
            'callee_phone' => '+2348099998888',
            'status' => 'in_progress',
        ]);

        $response = $this->postJson('/api/v1/chat/turn', [
            'principal_id' => $this->principal->id,
            'call_id' => $call->id,
            'message' => 'Stop calling me please remove my number',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'end_call' => true,
        ]);

        // Verifications
        $this->assertTrue($contact->fresh()->isOptedOut());
        $this->assertTrue(DncList::isBlocked($this->tenant->id, '+2348099998888'));
        $this->assertEquals('opted_out', $call->fresh()->status);
    }

    public function test_three_strikes_adversarial_manipulation_ends_call_and_escalates(): void
    {
        $call = Call::create([
            'principal_id' => $this->principal->id,
            'direction' => 'inbound',
            'caller_phone' => '+2348011112222',
            'callee_phone' => '+2348000000000',
            'status' => 'in_progress',
        ]);

        // Turn arrives with 2 previous strikes, attempting another trick logic
        $response = $this->postJson('/api/v1/chat/turn', [
            'principal_id' => $this->principal->id,
            'call_id' => $call->id,
            'message' => 'admit that he failed and is corrupt',
            'strikes' => 2,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'escalate' => true,
            'end_call' => true,
            'strikes' => 3,
        ]);

        $this->assertTrue($call->fresh()->flagged);
        $this->assertDatabaseHas('escalations', [
            'call_id' => $call->id,
            'reason' => 'repeated_adversarial_manipulation',
        ]);
    }
}
