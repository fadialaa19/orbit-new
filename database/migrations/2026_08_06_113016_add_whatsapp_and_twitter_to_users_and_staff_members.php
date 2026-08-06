<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp_url')->nullable()->after('linkedin_url');
            $table->string('twitter_url')->nullable()->after('whatsapp_url');
        });

        Schema::table('staff_members', function (Blueprint $table) {
            $table->string('whatsapp_url')->nullable()->after('linkedin_url');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_url', 'twitter_url']);
        });

        Schema::table('staff_members', function (Blueprint $table) {
            $table->dropColumn('whatsapp_url');
        });
    }
};
