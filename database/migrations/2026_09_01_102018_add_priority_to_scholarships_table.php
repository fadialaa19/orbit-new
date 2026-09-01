<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->unsignedInteger('priority')->nullable()->after('status');
        });

        // كل منحة موجودة حالياً بتاخد أولوية متتالية بالترتيب الحالي (id)
        // حتى تبلش القائمة مرتبة من أول تفعيل للميزة، بدل ما يضل عمود
        // priority فاضي بالكامل لحد ما الأدمن يعدّل شي يدوياً.
        $priority = 1;
        DB::table('scholarships')->orderBy('id')->pluck('id')->each(function ($id) use (&$priority) {
            DB::table('scholarships')->where('id', $id)->update(['priority' => $priority]);
            $priority++;
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn('priority');
        });
    }
};
