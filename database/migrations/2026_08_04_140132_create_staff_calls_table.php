<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('staff_calls', function (Blueprint $table) {
            $table->id();
            $table->string('scope')->unique();
            $table->string('meet_code')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_calls');
    }
};
