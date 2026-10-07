<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_documents', fn (Blueprint $table) => $table->string('legacy_public_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('student_documents', fn (Blueprint $table) => $table->dropColumn('legacy_public_path'));
    }
};
