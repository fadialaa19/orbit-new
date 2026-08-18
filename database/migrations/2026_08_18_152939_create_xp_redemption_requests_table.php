<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_redemption_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('xp_redemption_services')->cascadeOnDelete();
            // نسخة من الاسم والسعر وقت الطلب، حتى لو الأدمن غيّر سعر الخدمة
            // لاحقاً يضل الطلب القديم يعرض السعر الحقيقي اللي انخصم فعلياً.
            $table->string('service_name_snapshot');
            $table->unsignedInteger('xp_cost_snapshot');
            $table->string('status')->default('pending'); // pending, in_progress, completed, rejected
            $table->text('student_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_redemption_requests');
    }
};
