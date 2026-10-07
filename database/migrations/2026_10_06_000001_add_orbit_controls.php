<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedInteger('xp_interval_seconds')->default(3600);
            $table->unsignedInteger('xp_interval_reward')->default(25);
            $table->string('document_whatsapp_number')->nullable();
            $table->unsignedInteger('verification_min_seconds')->default(36000);
            $table->unsignedTinyInteger('verification_min_completion')->default(100);
            $table->text('verification_extra_requirements')->nullable();
        });
        Schema::table('scholarships', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('document_shipping_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('country');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_shipping_destinations');
        Schema::table('scholarships', fn (Blueprint $table) => $table->dropConstrainedForeignId('created_by'));
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn([
            'xp_interval_seconds', 'xp_interval_reward', 'document_whatsapp_number',
            'verification_min_seconds', 'verification_min_completion', 'verification_extra_requirements',
        ]));
    }
};
