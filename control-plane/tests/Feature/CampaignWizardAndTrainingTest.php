<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ForbiddenTopic;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignWizardAndTrainingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_campaign_builder_and_record_screens_render_successfully(): void
    {
        $this->get('/campaigns/create')
            ->assertStatus(200)
            ->assertSee('Start a New Campaign')
            ->assertSee('Select Campaign Audience')
            ->assertSee('Upload Bulk CSV')
            ->assertSee('From Records & Tags', false);

        $campaign = Campaign::first();
        $this->get("/campaigns/{$campaign->id}")
            ->assertStatus(200)
            ->assertSee($campaign->name)
            ->assertSee('Export Training Data (.jsonl)');
    }

    public function test_turnkey_campaign_wizard_attaches_mixed_audience_ingests_knowledge_saves_restrictions_and_exports_training_data(): void
    {
        $principal = Principal::first();
        $taggedContact = Contact::whereJsonContains('tags', 'farmers')->first();
        $recordContact = Contact::where('phone', '+2348031112233')->first();

        $response = $this->postJson('/api/v1/campaigns/wizard', [
            'principal_id' => $principal->id,
            'name' => 'Ondo South Farmers Solar Briefing',
            'language' => 'en',
            'script_opening' => 'Hello, this is an AI assistant calling on behalf of Governor Kayode. Say stop at any time to opt out.',
            'single_phone' => '08039991122',
            'single_name' => 'Chief Ogunleye',
            'pasted_numbers' => "+2348038881122\n08057771122",
            'csv_content' => "name,phone,state,lga,preferred_language,tags\nAmina Musa,08066661122,Ondo,Akure,en,\"farmers,women-coop\"",
            'selected_contact_ids' => [$recordContact->id],
            'selected_tags' => ['farmers'],
            'custom_knowledge_text' => 'Each agrarian cooperative receives 25 solar irrigation pumps free of charge in Q1 2027.',
            'inline_facts' => [
                ['key' => 'solar_pumps_qty', 'category' => 'service', 'value' => '25 solar irrigation pumps per cooperative'],
            ],
            'restrictions' => [
                'strict_knowledge_only' => true,
                'verbatim_numbers_rule' => true,
                'anti_defamation' => true,
                'custom_notes' => 'Keep tone warm and respectful.',
            ],
            'forbidden_topics' => [
                [
                    'topic' => 'foreign bank loans',
                    'action' => 'decline',
                    'approved_response' => 'All state agricultural grants are funded through local ministry allocations.',
                ],
            ],
            'retained_for_training' => true,
            'training_notes' => 'Agrarian solar rollout training archive',
            'launch_now' => false,
        ]);

        $response->assertStatus(201);
        $data = $response->json();

        // Single (1) + Pasted (2) + CSV (1) + Record (1) + Farmers tag (2 seeded contacts, with CSV contact deduplicated) = 7 unique contacts
        $this->assertGreaterThanOrEqual(6, $data['audience']['attached']);

        $campaignId = $data['data']['id'];
        $campaign = Campaign::findOrFail($campaignId);

        $this->assertTrue($campaign->retained_for_training);
        $this->assertEquals('Agrarian solar rollout training archive', $campaign->training_notes);
        $this->assertNotEmpty($campaign->knowledge_source_ids);

        // Verify briefing was ingested & approved
        $this->assertDatabaseHas('knowledge_sources', [
            'title' => 'Ondo South Farmers Solar Briefing — Campaign Briefing',
            'status' => 'approved',
        ]);

        // Verify inline fact saved
        $this->assertDatabaseHas('facts', [
            'key' => 'solar_pumps_qty',
            'value' => '25 solar irrigation pumps per cooperative',
        ]);

        // Verify restriction topic persisted
        $this->assertDatabaseHas('forbidden_topics', [
            'principal_id' => $principal->id,
            'topic' => 'foreign bank loans',
        ]);

        // Verify training JSONL export endpoint returns downloadable NDJSON
        $exportResponse = $this->get("/api/v1/campaigns/{$campaignId}/training-export");
        $exportResponse->assertStatus(200);
        $this->assertStringContainsString('Ondo South Farmers Solar Briefing', $exportResponse->getContent());
        $this->assertStringContainsString('25 solar irrigation pumps', $exportResponse->getContent());
    }
}
