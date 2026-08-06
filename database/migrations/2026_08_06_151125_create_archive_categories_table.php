<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // أقسام افتراضية جاهزة عند أول تشغيل، والمدير يقدر يضيف غيرها لاحقاً
        $now = now();
        \DB::table('archive_categories')->insert([
            ['name' => 'تقارير التسويق والإعلانات', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'التقارير الأكاديمية والمنح', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'التقارير الإدارية والاجتماعات', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_categories');
    }
};
