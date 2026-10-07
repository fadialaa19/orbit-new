<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_tasks', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('can_edit_student')->default(false);
            $table->boolean('can_upload_student_documents')->default(false);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('account_verified_at')->nullable();
        });
        Schema::create('account_verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_verification_requests');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('account_verified_at'));
        Schema::table('staff_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
            $table->dropColumn(['can_edit_student', 'can_upload_student_documents']);
        });
    }
};
