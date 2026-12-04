<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('action'); // dsar_export, dsar_erasure, recording_purged, inec_verified, voice_consent_verified
            $table->string('subject_identifier_hash')->index(); // SHA-256 of phone or ID for zero-PII audit trail
            $table->json('details')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'action']);
        });

        Schema::table('call_turns', function (Blueprint $table) {
            $table->string('watermark_id')->nullable()->after('guardrail_events');
            $table->string('watermark_signature')->nullable()->after('watermark_id');
        });

        Schema::table('voice_profiles', function (Blueprint $table) {
            $table->string('consent_hash')->nullable()->after('consent_verified_by');
            $table->string('watermark_salt')->nullable()->after('consent_hash');
        });
    }

    public function down(): void
    {
        Schema::table('voice_profiles', function (Blueprint $table) {
            $table->dropColumn(['consent_hash', 'watermark_salt']);
        });

        Schema::table('call_turns', function (Blueprint $table) {
            $table->dropColumn(['watermark_id', 'watermark_signature']);
        });

        Schema::dropIfExists('compliance_audit_logs');
    }
};
