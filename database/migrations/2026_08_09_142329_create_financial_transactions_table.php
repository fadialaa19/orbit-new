<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['revenue', 'expense']);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('category');
            $table->string('reference_number')->nullable();
            $table->string('recipient')->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->date('occurred_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'occurred_at']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
