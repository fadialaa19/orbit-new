<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_campaigns', function (Blueprint $table) {
            $table->string('short_description', 500)->nullable();
            $table->string('short_description_en', 500)->nullable();
        });
        Schema::table('fund_receiving_accounts', function (Blueprint $table) {
            $table->string('qr_path')->nullable();
        });
        Schema::create('fund_campaign_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('posting_key')->unique();
            $table->foreignId('donation_id')->constrained('fund_donations')->restrictOnDelete();
            $table->foreignId('source_campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->foreignId('target_campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });
        Schema::create('fund_student_limit_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('maximum_minor')->nullable();
            $table->unsignedInteger('max_active')->nullable();
            $table->unsignedInteger('max_yearly')->nullable();
            $table->timestamp('expires_at');
            $table->text('reason');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_student_limit_overrides');
        Schema::dropIfExists('fund_campaign_transfers');
        Schema::table('fund_campaigns', function (Blueprint $table) {
            $table->dropColumn(['short_description', 'short_description_en']);
        });
        Schema::table('fund_receiving_accounts', function (Blueprint $table) {
            $table->dropColumn('qr_path');
        });
    }
};
