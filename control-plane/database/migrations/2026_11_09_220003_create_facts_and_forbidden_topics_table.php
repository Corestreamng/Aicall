<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->string('key');
            $table->text('value');
            $table->enum('category', [
                'biography',
                'manifesto',
                'achievement',
                'price',
                'service',
                'address',
                'date'
            ]);
            $table->foreignId('source_id')->nullable()->constrained('knowledge_sources')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['principal_id', 'category']);
            $table->index(['principal_id', 'key']);
        });

        Schema::create('forbidden_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->string('topic');
            $table->enum('action', ['decline', 'escalate', 'end_call'])->default('decline');
            $table->text('approved_response');
            $table->timestamps();

            $table->index(['principal_id', 'topic']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forbidden_topics');
        Schema::dropIfExists('facts');
    }
};
