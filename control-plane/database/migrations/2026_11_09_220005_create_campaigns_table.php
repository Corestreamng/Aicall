<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->string('name');
            $table->text('objective');
            $table->string('language', 10)->default('en'); // en, pcm, ha, yo, ig
            $table->string('fallback_language', 10)->nullable();
            $table->text('script_opening'); // Mandatory AI disclosure & opt-out instructions
            $table->text('call_to_action');
            $table->json('calling_window'); // {"timezone": "Africa/Lagos", "start_time": "09:00", "end_time": "18:00", "days": [1,2,3,4,5]}
            $table->unsignedInteger('max_concurrency')->default(5);
            $table->json('retry_policy'); // {"max_attempts": 3, "retry_interval_minutes": 120}
            $table->enum('direction', ['outbound', 'inbound', 'both'])->default('outbound');
            $table->string('inbound_phone_number')->nullable();
            $table->json('compliance_flags'); // {"ndpa_basis": "consent", "inec_campaign_period_acknowledged": true, "ai_disclosure_confirmed": true}
            $table->enum('status', [
                'draft',
                'scheduled',
                'running',
                'paused',
                'completed',
                'cancelled'
            ])->default('draft');
            $table->timestamps();

            $table->index(['principal_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
