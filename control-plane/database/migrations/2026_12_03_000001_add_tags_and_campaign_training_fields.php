<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('contacts', 'tags')) {
                $table->json('tags')->nullable()->after('source');
            }
        });

        Schema::table('campaigns', function (Blueprint $table) {
            if (!Schema::hasColumn('campaigns', 'audience_summary')) {
                $table->json('audience_summary')->nullable()->after('compliance_flags');
            }
            if (!Schema::hasColumn('campaigns', 'knowledge_source_ids')) {
                $table->json('knowledge_source_ids')->nullable()->after('audience_summary');
            }
            if (!Schema::hasColumn('campaigns', 'custom_knowledge_text')) {
                $table->text('custom_knowledge_text')->nullable()->after('knowledge_source_ids');
            }
            if (!Schema::hasColumn('campaigns', 'restrictions')) {
                $table->json('restrictions')->nullable()->after('custom_knowledge_text');
            }
            if (!Schema::hasColumn('campaigns', 'retained_for_training')) {
                $table->boolean('retained_for_training')->default(true)->after('restrictions');
            }
            if (!Schema::hasColumn('campaigns', 'training_notes')) {
                $table->text('training_notes')->nullable()->after('retained_for_training');
            }
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $cols = array_filter([
                'audience_summary',
                'knowledge_source_ids',
                'custom_knowledge_text',
                'restrictions',
                'retained_for_training',
                'training_notes',
            ], fn ($col) => Schema::hasColumn('campaigns', $col));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'tags')) {
                $table->dropColumn('tags');
            }
        });
    }
};
