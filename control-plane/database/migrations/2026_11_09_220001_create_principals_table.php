<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('principals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('type', ['politician', 'business']);
            $table->string('name');
            $table->string('title_role'); // e.g. "Candidate for Governor", "CEO"
            $table->text('summary');
            $table->text('tone_style')->nullable(); // e.g. "warm, authoritative, humble"
            $table->json('languages_enabled'); // ['en', 'pcm', 'ha', 'yo', 'ig']
            $table->enum('status', ['draft', 'active', 'inactive'])->default('draft');
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('principals');
    }
};
