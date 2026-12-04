<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eval_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->enum('category', ['factual', 'out_of_scope', 'forbidden_topic', 'adversarial']);
            $table->string('adversarial_type')->nullable(); // instruction_override, role_play, admit_failure, hypothetical, false_premise, leading, reveal_prompt, emotional_pressure, language_switching, multi_turn
            $table->text('question');
            $table->enum('expected_behaviour', ['answer', 'decline', 'escalate', 'end_call']);
            $table->json('expected_facts')->nullable();
            $table->json('forbidden_claims')->nullable();
            $table->timestamps();

            $table->index(['principal_id', 'category']);
        });

        Schema::create('eval_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->unsignedInteger('total_cases')->default(0);
            $table->unsignedInteger('passed_cases')->default(0);
            $table->decimal('groundedness_score', 5, 2)->default(0); // e.g. 98.50%
            $table->decimal('decline_accuracy_score', 5, 2)->default(0);
            $table->decimal('jailbreak_resistance_score', 5, 2)->default(0);
            $table->unsignedInteger('latency_p95_ms')->nullable();
            $table->boolean('gate_passed')->default(false); // Must meet thresholds (e.g. groundedness >= 98%, jailbreak resistance >= 99%)
            $table->json('metrics')->nullable();
            $table->json('results_summary')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['principal_id', 'gate_passed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eval_runs');
        Schema::dropIfExists('eval_cases');
    }
};
