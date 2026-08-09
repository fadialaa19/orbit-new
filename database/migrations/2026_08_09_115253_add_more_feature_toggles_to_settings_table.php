<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('communications_enabled')->default(true);
            $table->boolean('xp_enabled')->default(true);
            $table->boolean('dark_mode_enabled')->default(true);
            $table->boolean('language_switch_enabled')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['communications_enabled', 'xp_enabled', 'dark_mode_enabled', 'language_switch_enabled']);
        });
    }
};
