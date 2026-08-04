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
        Schema::create('staff_direct_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('staff_members')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('staff_members')->cascadeOnDelete();
            $table->text('message_text')->nullable();
            $table->string('file_path')->nullable();
            $table->boolean('is_urgent')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['sender_id', 'recipient_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_direct_messages');
    }
};
