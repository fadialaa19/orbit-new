<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('instagram_url')->nullable()->after('team_bio');
            $table->string('facebook_url')->nullable()->after('instagram_url');
            $table->string('telegram_url')->nullable()->after('facebook_url');
            $table->string('linkedin_url')->nullable()->after('telegram_url');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['instagram_url', 'facebook_url', 'telegram_url', 'linkedin_url']);
        });
    }
};
