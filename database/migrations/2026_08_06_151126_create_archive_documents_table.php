<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('category_id')->constrained('archive_categories')->cascadeOnDelete();
            // الموظف صاحب العمل الموثَّق - قد يختلف عمّن رفعه فعلياً (المدير ممكن يرفع نيابة عنه)
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->foreignId('archived_by')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->string('file_path')->nullable();
            $table->string('external_link')->nullable();
            $table->date('worked_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('rating_note')->nullable();
            // المهمة الأصلية لو تمت الأرشفة تلقائياً عند اعتماد التسليم
            $table->foreignId('source_task_id')->nullable()->constrained('staff_tasks')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_documents');
    }
};
