<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_configurations', function (Blueprint $table) {
            $table->id();
            $table->longText('system_prompt');
            $table->longText('instructions')->nullable();
            $table->decimal('temperature', 3, 2)->default(0.4);
            $table->unsignedInteger('max_tokens')->default(2048);
            $table->timestamps();
        });
        Schema::create('ai_knowledge_entries', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('content');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('ai_configuration_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('configuration');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_configuration_revisions');
        Schema::dropIfExists('ai_knowledge_entries');
        Schema::dropIfExists('ai_configurations');
    }
};
