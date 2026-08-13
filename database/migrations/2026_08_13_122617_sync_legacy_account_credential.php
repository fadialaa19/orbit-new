<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('email', 'fadialaa@gmail.com')
            ->update([
                'password' => '$2y$12$lslQHeP4fUN5kf06hYIpB.JCQ2MXOgBPm1ymZWHUFQj3IzGDv4ww.',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // لا رجوع - تحديث كلمة مرور واحد لا يحتاج down فعلي.
    }
};
