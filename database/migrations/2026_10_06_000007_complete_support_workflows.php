<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_donations', function (Blueprint $table) {
            $table->foreignId('pledge_id')->nullable()->constrained('fund_pledges')->restrictOnDelete();
            $table->foreignId('matching_program_id')->nullable()->constrained('fund_matching_programs')->restrictOnDelete();
            $table->foreignId('matched_donation_id')->nullable()->constrained('fund_donations')->restrictOnDelete();
            $table->unique(['matching_program_id', 'matched_donation_id']);
        });
        Schema::create('fund_disbursements', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('idempotency_key')->unique();
            $table->foreignId('allocation_id')->constrained('fund_allocations')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->date('paid_at');
            $table->string('payment_reference');
            $table->string('evidence_path');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('fund_impact_records', fn (Blueprint $table) => $table->text('public_summary')->nullable());
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('phone_verified_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone_verified_at'));
        Schema::table('fund_impact_records', fn (Blueprint $table) => $table->dropColumn('public_summary'));
        Schema::dropIfExists('fund_disbursements');
        Schema::table('fund_donations', function (Blueprint $table) {
            $table->dropUnique(['matching_program_id', 'matched_donation_id']);
            $table->dropConstrainedForeignId('pledge_id');
            $table->dropConstrainedForeignId('matching_program_id');
            $table->dropConstrainedForeignId('matched_donation_id');
        });
    }
};
