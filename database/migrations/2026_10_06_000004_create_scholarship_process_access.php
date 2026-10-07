<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->boolean('process_enabled')->default(false);
            $table->decimal('process_price', 12, 2)->default(0);
            $table->text('process_locked_message')->nullable();
        });
        Schema::create('scholarship_process_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['scholarship_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_process_access');
        Schema::table('scholarships', fn (Blueprint $table) => $table->dropColumn(['process_enabled', 'process_price', 'process_locked_message']));
    }
};
