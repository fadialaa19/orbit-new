<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_tickets', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('submission_note');
            $table->dateTime('submitted_at')->nullable()->after('rejection_reason');
            $table->dateTime('undo_until')->nullable()->after('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('service_tickets', function (Blueprint $table) {
            $table->dropColumn(['rejection_reason', 'submitted_at', 'undo_until']);
        });
    }
};
