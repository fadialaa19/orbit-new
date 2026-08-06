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
            // وصولاً محدوداً (عرض + رفع مستنداته هو فقط) بدون ترفيعه لمدير
            $table->boolean('can_access_archive')->default(false)->after('show_on_site');
        });
    }

    public function down(): void
    {
        Schema::table('staff_members', function (Blueprint $table) {
            $table->dropColumn('can_access_archive');
        });
    }
};
