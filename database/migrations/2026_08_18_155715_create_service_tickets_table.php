<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_tickets', function (Blueprint $table) {
            $table->id();
            // الحقل الإجباري الوحيد - رقم هوية الطالب بالموقع، الباقي اختياري.
            $table->string('student_site_id');
            $table->unsignedInteger('service_price')->nullable();
            $table->string('student_data_path')->nullable();
            $table->string('extra_link')->nullable();
            $table->text('admin_notes')->nullable();
            $table->string('status')->default('pending'); // pending, claimed, submitted, completed
            $table->foreignId('claimed_by')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->json('deliverable_paths')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_tickets');
    }
};
