<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->enum('direction', ['outbound', 'inbound']);
            $table->string('caller_phone');
            $table->string('callee_phone');
            $table->string('telephony_provider')->nullable(); // africas_talking, twilio, telnyx
            $table->string('telephony_session_id')->nullable()->index();
            $table->enum('status', [
                'queued',
                'ringing',
                'in_progress',
                'completed',
                'failed',
                'busy',
                'no_answer',
                'opted_out'
            ])->default('queued');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration')->default(0); // in seconds
            $table->string('recording_path')->nullable();
            $table->longText('transcript')->nullable();
            $table->text('summary')->nullable();
            $table->string('sentiment')->nullable(); // positive, neutral, negative, hostile
            $table->string('outcome')->nullable(); // answered_questions, callback_requested, refused, opt_out, etc.
            $table->boolean('flagged')->default(false);
            $table->timestamps();

            $table->index(['principal_id', 'status']);
            $table->index(['campaign_id', 'status']);
        });

        Schema::create('call_turns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained('calls')->cascadeOnDelete();
            $table->unsignedInteger('turn_number');
            $table->enum('speaker', ['caller', 'agent']);
            $table->text('text');
            $table->json('retrieved_chunk_ids')->nullable();
            $table->json('verification_result')->nullable(); // {"supported": true|false, "unsupported_claims": []}
            $table->json('guardrail_events')->nullable(); // flags for prompt-injection, manipulation, etc.
            $table->timestamps();

            $table->index(['call_id', 'turn_number']);
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained('calls')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->enum('interest_level', ['high', 'medium', 'low', 'none'])->default('medium');
            $table->boolean('callback_requested')->default(false);
            $table->timestamp('callback_scheduled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['call_id', 'interest_level']);
        });

        Schema::create('escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained('calls')->cascadeOnDelete();
            $table->string('reason'); // complaint, human_requested, repeated_manipulation, forbidden_topic, emergency
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->index(['call_id', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escalations');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('call_turns');
        Schema::dropIfExists('calls');
    }
};
