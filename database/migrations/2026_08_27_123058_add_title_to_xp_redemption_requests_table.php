<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('xp_redemption_requests', function (Blueprint $table) {
            // اسم مخصص يقدر الأدمن يعطيه للمحادثة/الطلب بدل الاعتماد بس على
            // اسم الخدمة الافتراضي - اختياري، وبيرجع لاسم الخدمة لو فاضي.
            $table->string('title')->nullable()->after('service_name_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('xp_redemption_requests', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
