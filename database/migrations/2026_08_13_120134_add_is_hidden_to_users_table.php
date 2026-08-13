<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // حساب مخفي بالكامل عن أي قائمة بالواجهة (المدراء، لوحة التحكم،
            // صفحة الفريق العامة...) - يسجّل دخوله عادي من /login متل أي
            // حساب، بس ما بيظهر لأي حد يتصفح القوائم.
            $table->boolean('is_hidden')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_hidden');
        });
    }
};
