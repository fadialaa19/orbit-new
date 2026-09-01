<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            // رابط الانضمام الفعلي (Zoom/Google Meet/...) - ما بيظهر للطالب
            // إلا بعد ما يحجز مقعد، عشان بس اللي حاجز هو اللي يقدر يحضر.
            $table->string('meet_link');
            $table->dateTime('scheduled_at');
            $table->unsignedInteger('xp_reward')->default(50);
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meets');
    }
};
