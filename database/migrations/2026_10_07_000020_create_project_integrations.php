<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_integrations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('url');
            $table->text('secret');
            $table->boolean('is_active')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('project_integration_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_id')->constrained('project_integrations')->restrictOnDelete();
            $table->foreignId('event_id')->constrained('project_application_events')->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('delivered_at')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamps();
            $table->unique(['integration_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_integration_deliveries');
        Schema::dropIfExists('project_integrations');
    }
};
