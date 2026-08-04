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
        Schema::table('staff_tasks', function (Blueprint $table) {
            $table->string('submission_link')->nullable()->after('submission_file');
            $table->unsignedInteger('employee_sort_order')->default(0)->after('priority');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_tasks', function (Blueprint $table) {
            $table->dropColumn(['submission_link', 'employee_sort_order']);
        });
    }
};
