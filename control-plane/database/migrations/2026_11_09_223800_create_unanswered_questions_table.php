<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unanswered_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->foreignId('call_id')->nullable()->constrained('calls')->nullOnDelete();
            $table->text('question');
            $table->string('caller_phone')->nullable();
            $table->enum('status', ['pending', 'addressed', 'dismissed'])->default('pending');
            $table->unsignedInteger('frequency')->default(1);
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['principal_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unanswered_questions');
    }
};
