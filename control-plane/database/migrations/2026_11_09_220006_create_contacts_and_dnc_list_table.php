<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('phone'); // E.164
            $table->string('preferred_language', 10)->default('en');
            $table->string('lga')->nullable();
            $table->string('ward')->nullable();
            $table->string('state')->nullable();
            $table->string('source')->nullable();
            $table->string('lawful_basis')->default('consent'); // consent, legitimate_interest
            $table->enum('consent_status', ['granted', 'pending', 'revoked'])->default('granted');
            $table->timestamp('opted_out_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'phone']);
            $table->index(['tenant_id', 'consent_status']);
        });

        Schema::create('dnc_list', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('phone');
            $table->string('reason'); // e.g. "caller_opt_out", "manual_admin", "complaint"
            $table->timestamp('added_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dnc_list');
        Schema::dropIfExists('contacts');
    }
};
