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
        Schema::table('announcements', function (Blueprint $table) {
            // صورة غلاف اختيارية تظهر بكارد الإعلان وصفحته الكاملة.
            $table->string('image')->nullable()->after('icon');
            // محتوى تفصيلي كامل لصفحة الإعلان المستقلة - منفصل عن "body" اللي
            // يبقى نص مختصر (تيزر) يظهر بالبانر والكارد فقط.
            $table->longText('content')->nullable()->after('body');
            $table->unsignedInteger('views_count')->default(0)->after('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['image', 'content', 'views_count']);
        });
    }
};
