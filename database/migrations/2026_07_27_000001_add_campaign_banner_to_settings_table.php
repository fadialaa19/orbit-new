<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('campaign_banner_headline')->nullable()->after('document_service_enabled');
            $table->dateTime('campaign_banner_target_at')->nullable()->after('campaign_banner_headline');
            $table->string('campaign_banner_expired_title')->nullable()->after('campaign_banner_target_at');
            $table->text('campaign_banner_expired_text')->nullable()->after('campaign_banner_expired_title');
            $table->string('campaign_banner_button_text')->nullable()->after('campaign_banner_expired_text');
            $table->string('campaign_banner_button_url')->nullable()->after('campaign_banner_button_text');
            $table->unsignedInteger('campaign_banner_xp_gift')->nullable()->after('campaign_banner_button_url');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'campaign_banner_headline',
                'campaign_banner_target_at',
                'campaign_banner_expired_title',
                'campaign_banner_expired_text',
                'campaign_banner_button_text',
                'campaign_banner_button_url',
                'campaign_banner_xp_gift',
            ]);
        });
    }
};
