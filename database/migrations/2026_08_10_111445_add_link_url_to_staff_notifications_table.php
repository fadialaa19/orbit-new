<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_notifications', function (Blueprint $table) {
            // رابط جاهز لصفحة المصدر (المهمة، شات الفريق، محادثة خاصة...) حتى
            // الموظف يقدر يضغط على الإشعار ويروح مباشرة لمكان الحدث بدل ما
            // يضل يدوّر عليه يدوياً.
            $table->string('link_url')->nullable()->after('staff_task_id');
        });
    }

    public function down(): void
    {
        Schema::table('staff_notifications', function (Blueprint $table) {
            $table->dropColumn('link_url');
        });
    }
};
