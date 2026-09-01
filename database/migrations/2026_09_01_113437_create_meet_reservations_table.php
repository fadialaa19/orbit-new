<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meet_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meet_id')->constrained('meets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // "حضر" = دخل اللقاء (مهما كانت المدة)، "حضر للنهاية" = ضل لآخر
            // اللقاء - الاثنين يعلّمهم الأدمن يدوياً بعد مراجعة قائمة الحضور
            // الفعلية من منصة الاجتماع (Zoom/Meet).
            $table->boolean('attended')->default(false);
            $table->boolean('attended_full')->default(false);
            // يمنع منح نقاط XP مرتين لو الأدمن عدّل الحالة أكثر من مرة بالغلط.
            $table->boolean('xp_awarded')->default(false);
            $table->timestamps();

            $table->unique(['meet_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meet_reservations');
    }
};
