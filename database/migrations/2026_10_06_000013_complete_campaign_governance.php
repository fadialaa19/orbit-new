<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_campaigns', function (Blueprint $table) {
            $table->string('category')->default('general_education');
            $table->json('private_documents')->nullable();
            $table->json('risk_flags')->nullable();
        });
        Schema::table('fund_audit_events', function (Blueprint $table) {
            $table->string('actor_role')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
        });
        Schema::table('fund_donors', function (Blueprint $table) {
            $table->string('public_name')->nullable();
            $table->boolean('is_public')->default(false);
        });
        Schema::create('fund_campaign_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->boolean('is_public')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('fund_receipt_actions', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key')->unique();
            $table->foreignId('donation_id')->constrained('fund_donations')->restrictOnDelete();
            $table->foreignId('old_receipt_id')->constrained('fund_receipts')->restrictOnDelete();
            $table->foreignId('new_receipt_id')->nullable()->constrained('fund_receipts')->restrictOnDelete();
            $table->string('action');
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
        });
        Schema::create('fund_campaign_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->foreignId('donor_id')->constrained('fund_donors')->restrictOnDelete();
            $table->string('public_name');
            $table->string('logo_path')->nullable();
            $table->string('website')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->unique(['campaign_id', 'donor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_campaign_partners');
        Schema::dropIfExists('fund_campaign_updates');
        Schema::dropIfExists('fund_receipt_actions');
        Schema::table('fund_donors', fn (Blueprint $table) => $table->dropColumn(['public_name', 'is_public']));
        Schema::table('fund_audit_events', fn (Blueprint $table) => $table->dropColumn(['actor_role', 'ip_address', 'metadata']));
        Schema::table('fund_campaigns', fn (Blueprint $table) => $table->dropColumn(['category', 'private_documents', 'risk_flags']));
    }
};
