<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_support_notice_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained('fund_donors')->restrictOnDelete();
            $table->string('notice_key');
            $table->date('cycle');
            $table->timestamp('created_at');
            $table->unique(['donor_id', 'notice_key', 'cycle'], 'guest_notice_daily_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_support_notice_deliveries');
    }
};
