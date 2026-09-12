<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->string('university_url', 2000)->nullable()->after('university');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->boolean('show_in_banner')->default(true)->after('is_active')->index();
        });

        Schema::table('service_tickets', function (Blueprint $table) {
            $table->string('title')->nullable()->after('id');
            $table->dateTime('deadline_at')->nullable()->after('admin_notes');
            $table->text('submission_note')->nullable()->after('deliverable_paths');
        });

        // SQLite cannot safely alter a column default in-place. Application
        // writes are forced to ILS below, while production databases get the
        // matching schema default as well.
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('financial_transactions', function (Blueprint $table) {
                $table->string('currency', 3)->default('ILS')->change();
            });
        }

        // Existing amounts were entered as shekels but some rows were labelled
        // as dollars by mistake. Relabel them only; no currency conversion.
        DB::table('financial_transactions')->update(['currency' => 'ILS']);
        DB::table('settings')->update(['language_switch_enabled' => true]);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('financial_transactions', function (Blueprint $table) {
                $table->string('currency', 3)->default('USD')->change();
            });
        }

        Schema::table('service_tickets', function (Blueprint $table) {
            $table->dropColumn(['title', 'deadline_at', 'submission_note']);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('show_in_banner');
        });

        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropColumn('university_url');
        });
    }
};
