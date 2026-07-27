<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('official_documents', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->nullable()->after('description');
            $table->boolean('show_price')->default(false)->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('official_documents', function (Blueprint $table) {
            $table->dropColumn(['price', 'show_price']);
        });
    }
};
