<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('profile_completion_override')->nullable()->after('profile_completion');
        });

        Schema::table('scholarships', function (Blueprint $table) {
            $table->string('university_url', 2000)->nullable()->after('university');
            $table->softDeletes();
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dateTime('registration_deadline')->nullable()->after('link_label')->index();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('campaign_banner_enabled')->default(true)->after('campaign_banner_xp_gift');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('campaign_banner_enabled');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('registration_deadline');
        });

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('university_url');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_completion_override');
        });
    }
};
