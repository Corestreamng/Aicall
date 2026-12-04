<?php

namespace Tests\Feature;

use App\Models\Fact;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantAndPrincipalScaffoldTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_and_principal_data_model_hierarchy(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);

        $tenant = Tenant::where('slug', 'default-campaign')->firstOrFail();
        $admin = User::where('email', 'admin@platform.test')->firstOrFail();

        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertTrue($admin->can('manage principals'));

        $principal = Principal::create([
            'tenant_id' => $tenant->id,
            'type' => 'politician',
            'name' => 'Governor Kayode',
            'title_role' => 'Executive Governor',
            'summary' => 'State administration and economic expansion',
            'tone_style' => 'dignified, visionary, accessible',
            'languages_enabled' => ['en', 'yo', 'pcm'],
            'status' => 'active',
        ]);

        $source = KnowledgeSource::create([
            'principal_id' => $principal->id,
            'type' => 'document',
            'title' => '2027 Infrastructure Manifesto',
            'raw_content' => 'The Governor pledged 500km of rural roads in Ondo South.',
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'version' => 1,
        ]);

        $chunk = KnowledgeChunk::create([
            'source_id' => $source->id,
            'principal_id' => $principal->id,
            'content' => '500km of rural roads in Ondo South to be constructed.',
            'language' => 'en',
            'metadata' => ['section' => 'transport'],
        ]);

        $fact = Fact::create([
            'principal_id' => $principal->id,
            'key' => 'rural_roads_target_km',
            'value' => '500km',
            'category' => 'manifesto',
            'source_id' => $source->id,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $this->assertCount(1, $principal->knowledgeSources);
        $this->assertCount(1, $principal->knowledgeChunks);
        $this->assertCount(1, $principal->facts);
        $this->assertTrue($source->isApproved());
        $this->assertTrue($fact->isVerified());
    }
}
