<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archive_categories', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->string('cover_image')->nullable()->after('description');
            $table->foreignId('created_by')->nullable()->after('cover_image')->constrained('staff_members')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('archive_categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['description', 'cover_image']);
        });
    }
};
