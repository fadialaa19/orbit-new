<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_notice_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('notice_key');
            $table->date('cycle');
            $table->timestamp('created_at');
            $table->unique(['user_id', 'notice_key', 'cycle']);
        });
        Schema::create('fund_campaign_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('fund_campaigns')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('beneficiary_target')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('achieved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_campaign_milestones');
        Schema::dropIfExists('support_notice_deliveries');
    }
};
