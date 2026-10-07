<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('type')->default('orbit');
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('title_en')->nullable();
            $table->text('description');
            $table->text('description_en')->nullable();
            $table->string('cover_path')->nullable();
            $table->unsignedBigInteger('goal_minor');
            $table->string('currency', 3);
            $table->string('status')->default('draft')->index();
            $table->boolean('is_visible')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('scholarship_id')->nullable()->constrained()->nullOnDelete();
            $table->text('use_of_funds')->nullable();
            $table->json('visibility')->nullable();
            $table->json('consent')->nullable();
            $table->string('overflow_rule')->default('stop');
            $table->foreignId('overflow_campaign_id')->nullable()->constrained('fund_campaigns')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
        Schema::create('fund_donors', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('country')->nullable();
            $table->boolean('anonymous')->default(false);
            $table->json('consent')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });
        Schema::create('fund_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->string('icon_path')->nullable();
            $table->text('instructions')->nullable();
            $table->json('currencies');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_recommended')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('fund_receiving_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_method_id')->constrained('fund_payment_methods')->restrictOnDelete();
            $table->string('holder');
            $table->string('number')->nullable();
            $table->string('iban')->nullable();
            $table->string('swift')->nullable();
            $table->string('currency', 3);
            $table->string('country')->nullable();
            $table->json('campaign_ids')->nullable();
            $table->boolean('is_active')->default(false);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
        Schema::create('fund_donations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('idempotency_key')->unique();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->foreignId('donor_id')->constrained('fund_donors')->restrictOnDelete();
            $table->foreignId('receiving_account_id')->constrained('fund_receiving_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('claimed_minor');
            $table->unsignedBigInteger('verified_minor')->nullable();
            $table->string('original_currency', 3);
            $table->unsignedBigInteger('exchange_rate_micros')->nullable();
            $table->unsignedBigInteger('converted_minor')->nullable();
            $table->string('transaction_reference')->index();
            $table->string('sender_account')->nullable();
            $table->string('account_holder')->nullable();
            $table->date('transfer_date');
            $table->text('message')->nullable();
            $table->text('notes')->nullable();
            $table->text('review_note')->nullable();
            $table->json('consent')->nullable();
            $table->string('evidence_path');
            $table->string('evidence_hash', 64)->index();
            $table->string('status')->default('pending_review')->index();
            $table->boolean('duplicate_resolved')->default(false);
            $table->foreignId('first_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
        Schema::create('fund_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('posting_key')->unique();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->foreignId('donation_id')->nullable()->constrained('fund_donations')->restrictOnDelete();
            $table->string('kind');
            $table->bigInteger('delta_minor');
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('fund_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('donation_id')->constrained('fund_donations')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('valid');
            $table->json('snapshot');
            $table->text('void_reason')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['donation_id', 'version']);
        });
        Schema::create('fund_refunds', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('idempotency_key')->unique();
            $table->foreignId('donation_id')->constrained('fund_donations')->restrictOnDelete();
            $table->unsignedBigInteger('original_minor');
            $table->unsignedBigInteger('campaign_minor');
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('fund_allocations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('idempotency_key')->unique();
            $table->foreignId('donation_id')->constrained('fund_donations')->restrictOnDelete();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->string('beneficiary');
            $table->string('category');
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedBigInteger('spent_minor')->default(0);
            $table->string('status')->default('allocated');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('fund_impact_records', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('allocation_id')->constrained('fund_allocations')->restrictOnDelete();
            $table->text('summary');
            $table->string('evidence_path')->nullable();
            $table->string('visibility')->default('internal');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('fund_holds', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->text('reason');
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id']);
        });
        Schema::create('fund_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('fund_campaign_amendments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->json('proposed');
            $table->json('previous');
            $table->string('status')->default('pending');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
        Schema::create('fund_pledges', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('idempotency_key')->unique();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->foreignId('donor_id')->constrained('fund_donors')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('status')->default('pledged');
            $table->date('due_at')->nullable();
            $table->timestamps();
        });
        Schema::create('fund_matching_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->foreignId('donor_id')->constrained('fund_donors')->restrictOnDelete();
            $table->unsignedBigInteger('ratio_micros')->default(1000000);
            $table->unsignedBigInteger('maximum_minor');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        Schema::create('fund_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receiving_account_id')->constrained('fund_receiving_accounts')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('statement_minor');
            $table->unsignedBigInteger('recorded_minor');
            $table->bigInteger('difference_minor');
            $table->string('status');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->text('finance_totp_secret')->nullable();
            $table->timestamp('finance_totp_confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['finance_totp_secret', 'finance_totp_confirmed_at']));
        foreach (['fund_reconciliations', 'fund_matching_programs', 'fund_pledges', 'fund_campaign_amendments', 'fund_audit_events', 'fund_holds', 'fund_impact_records', 'fund_allocations', 'fund_refunds', 'fund_receipts', 'fund_ledger_entries', 'fund_donations', 'fund_receiving_accounts', 'fund_payment_methods', 'fund_donors', 'fund_campaigns'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
