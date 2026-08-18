<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // مشاركة فولدر بالأرشيف مع موظف معيّن، بصلاحيات مستقلة عن بعضها
        // (عرض/تعديل/إضافة/حذف) بالضبط زي مشاركة فولدر بگوگل درايف - كل
        // موظف إله سطر واحد لكل فولدر شاركوه معه.
        Schema::create('archive_folder_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('archive_category_id')->constrained('archive_categories')->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->boolean('can_view')->default(true);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_add')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->timestamps();

            $table->unique(['archive_category_id', 'staff_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_folder_permissions');
    }
};
