<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_saved_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->json('filters');
            $table->timestamps();
        });
        Schema::create('project_deletion_audits', function (Blueprint $table) {
            $table->id();
            $table->string('reference');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason');
            $table->timestamp('created_at');
        });
        Schema::table('project_application_rounds', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_saved_views');
        Schema::dropIfExists('project_deletion_audits');
        Schema::table('project_application_rounds', function (Blueprint $table) {
            $table->dropColumn(['slug', 'description']);
        });
    }
};
