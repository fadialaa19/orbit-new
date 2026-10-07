<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_impact_records', function (Blueprint $table) {
            $table->string('public_evidence_path')->nullable();
            $table->string('public_evidence_hash', 64)->nullable();
            $table->foreignId('public_evidence_reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('public_evidence_reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fund_impact_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('public_evidence_reviewed_by');
            $table->dropColumn(['public_evidence_path', 'public_evidence_hash', 'public_evidence_reviewed_at']);
        });
    }
};
