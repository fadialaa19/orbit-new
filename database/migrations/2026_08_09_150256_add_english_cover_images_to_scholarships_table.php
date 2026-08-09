<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            // اختياريان - لو ما انرفعوا، الواجهة الإنجليزية بترجع تلقائياً للصورة
            // العربية (main_image / main_image_mobile) بدل ما تظهر فاضية.
            $table->string('main_image_en')->nullable()->after('main_image');
            $table->string('main_image_mobile_en')->nullable()->after('main_image_mobile');
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn(['main_image_en', 'main_image_mobile_en']);
        });
    }
};
