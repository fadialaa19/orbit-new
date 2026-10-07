<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_documents', fn (Blueprint $table) => $table->string('storage_disk')->default('public'));
        Schema::create('student_access_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('staff_tasks')->nullOnDelete();
            $table->unsignedBigInteger('actor_id');
            $table->string('actor_guard');
            $table->string('action');
            $table->unsignedBigInteger('document_id')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_access_events');
        Schema::table('student_documents', fn (Blueprint $table) => $table->dropColumn('storage_disk'));
    }
};
