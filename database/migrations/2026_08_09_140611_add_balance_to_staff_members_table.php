<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_members', function (Blueprint $table) {
            // رصيد بالشيكل - يزيد تلقائياً عند اعتماد مهمة لها سعر خدمة،
            // وقابل للتعديل المباشر من الأدمن (تسويات، سحوبات، إلخ)
            $table->decimal('balance', 10, 2)->default(0)->after('can_access_archive');
        });
    }

    public function down(): void
    {
        Schema::table('staff_members', function (Blueprint $table) {
            $table->dropColumn('balance');
        });
    }
};
