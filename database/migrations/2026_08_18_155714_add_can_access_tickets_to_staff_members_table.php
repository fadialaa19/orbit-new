<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_members', function (Blueprint $table) {
            // مدير المهام يملك وصول كامل تلقائياً - هذا العمود يمنح موظف عادي
            // وصولاً لصفحة "الطلبات المتوفرة حالياً" (المطالبة بتذاكر الخدمات)
            // بدون ترفيعه لمدير، بنفس نمط can_access_archive.
            $table->boolean('can_access_tickets')->default(false)->after('can_access_archive');
        });
    }

    public function down(): void
    {
        Schema::table('staff_members', function (Blueprint $table) {
            $table->dropColumn('can_access_tickets');
        });
    }
};
