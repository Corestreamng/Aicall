<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->enum('type', ['document', 'url', 'manual_faq', 'fact']);
            $table->string('title');
            $table->longText('raw_content');
            $table->string('file_path')->nullable();
            $table->enum('status', ['draft', 'approved', 'archived'])->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['principal_id', 'status']);
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');
        }

        Schema::create('knowledge_chunks', function (Blueprint $table) use ($driver) {
            $table->id();
            $table->foreignId('source_id')->constrained('knowledge_sources')->cascadeOnDelete();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->text('content');
            $table->string('language', 10)->default('en');
            $table->json('metadata')->nullable();
            if ($driver !== 'pgsql') {
                $table->json('embedding')->nullable();
            }
            $table->timestamps();

            $table->index(['principal_id', 'language']);
        });

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE knowledge_chunks ADD COLUMN embedding vector(1536) NULL;');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_chunks');
        Schema::dropIfExists('knowledge_sources');
    }
};
