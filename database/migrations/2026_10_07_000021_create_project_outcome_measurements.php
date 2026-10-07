<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_outcome_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supported_project_id')->constrained('supported_projects')->cascadeOnDelete();
            $table->string('metric', 100);
            $table->string('unit', 30)->default('count');
            $table->decimal('before_value', 18, 2)->default(0);
            $table->decimal('after_value', 18, 2);
            $table->date('measured_at');
            $table->text('evidence_notes');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['supported_project_id', 'metric']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_outcome_measurements');
    }
};
