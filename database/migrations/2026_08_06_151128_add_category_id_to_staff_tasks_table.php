<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_tasks', function (Blueprint $table) {
            // اختياري - لو المدير حدده عند إنشاء المهمة، بيُستخدم لأرشفة تسليمها
            // تلقائياً تحت هذا التصنيف عند اعتمادها
            $table->foreignId('category_id')->nullable()->after('assigned_by')
                ->constrained('archive_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('staff_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
