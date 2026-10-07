<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_application_reviews', fn (Blueprint $table) => $table->unsignedSmallInteger('total_score')->default(0));
        DB::table('project_application_reviews')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('project_application_reviews')->where('id', $row->id)->update(['total_score' => array_sum(json_decode($row->scores, true) ?? [])]);
            }
        });
        Schema::table('fund_donations', fn (Blueprint $table) => $table->uuid('last_update_key')->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('project_application_reviews', fn (Blueprint $table) => $table->dropColumn('total_score'));
        Schema::table('fund_donations', fn (Blueprint $table) => $table->dropColumn('last_update_key'));
    }
};
