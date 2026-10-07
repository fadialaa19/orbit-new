<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_automation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger');
            $table->json('conditions');
            $table->json('actions');
            $table->boolean('is_active')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('project_automation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_id')->constrained('project_automation_rules')->restrictOnDelete();
            $table->foreignId('event_id')->constrained('project_application_events')->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->unique(['rule_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_automation_runs');
        Schema::dropIfExists('project_automation_rules');
    }
};
