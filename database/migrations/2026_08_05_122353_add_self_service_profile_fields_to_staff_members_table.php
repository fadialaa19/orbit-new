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
        Schema::table('staff_members', function (Blueprint $table) {
            $table->string('location')->nullable()->after('job_title');
            $table->string('phone')->nullable()->after('location');
            $table->string('backup_phone')->nullable()->after('phone');
            $table->string('backup_email')->nullable()->after('backup_phone');
            $table->text('team_bio')->nullable()->after('backup_email');
            $table->string('instagram_url')->nullable()->after('team_bio');
            $table->string('facebook_url')->nullable()->after('instagram_url');
            $table->string('telegram_url')->nullable()->after('facebook_url');
            $table->string('twitter_url')->nullable()->after('telegram_url');
            $table->string('linkedin_url')->nullable()->after('twitter_url');
            $table->boolean('show_on_site')->default(false)->after('linkedin_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_members', function (Blueprint $table) {
            $table->dropColumn([
                'location', 'phone', 'backup_phone', 'backup_email', 'team_bio',
                'instagram_url', 'facebook_url', 'telegram_url', 'twitter_url', 'linkedin_url', 'show_on_site',
            ]);
        });
    }
};
