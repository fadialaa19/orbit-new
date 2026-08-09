<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_tasks', function (Blueprint $table) {
            // اختياري - لموظفين خارجيين يشتغلوا بالقطعة، مدراء الأقسام
            // بالعادة ما يحتاجوها. عند اعتماد المهمة، هذا المبلغ يُضاف
            // تلقائياً لرصيد الموظف المسؤول عنها.
            $table->decimal('service_price', 10, 2)->nullable()->after('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('staff_tasks', function (Blueprint $table) {
            $table->dropColumn('service_price');
        });
    }
};
