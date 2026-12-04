<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->string('provider'); // elevenlabs, cartesia, playht
            $table->string('provider_voice_id')->nullable();
            $table->json('sample_files'); // array of paths/URLs
            $table->string('consent_document_path');
            $table->string('consent_signed_by');
            $table->timestamp('consent_signed_at');
            $table->foreignId('consent_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('consent_verified_at')->nullable();
            $table->enum('status', [
                'pending_verification',
                'verified',
                'cloned',
                'revoked',
                'rejected'
            ])->default('pending_verification');
            $table->json('language_settings')->nullable(); // accent, speed, stability, fallback voices
            $table->json('audit_metadata')->nullable(); // watermarking, ip, hash
            $table->timestamps();

            $table->index(['principal_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_profiles');
    }
};
