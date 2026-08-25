<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * لقينا (عبر لوگز تشخيصية) حساب مستخدم فعلي عمود role فيه NULL رغم إنه
     * enum NOT NULL DEFAULT 'student' بالمخطط - هاد كان بيكسر كل قرار
     * توجيه مبني على الدور (GoogleAuthController, EnsureIsStudent,
     * CheckPermission) وبيسبب "ping-pong" بين /dashboard/student
     * و/admin/dashboard لأي حساب بنفس الحالة. منرجّع القيمة لنفس افتراضي
     * العمود نفسه لأي صف موجود فعلاً NULL، ومنسجّل عدد الصفوف المتأثرة
     * لتوثيق الحادثة.
     */
    public function up(): void
    {
        $roleFixed = DB::table('users')->whereNull('role')->update(['role' => 'student']);
        $statusFixed = DB::table('users')->whereNull('status')->update(['status' => 'active']);

        if ($roleFixed > 0 || $statusFixed > 0) {
            Log::warning('Backfilled NULL role/status on users table', [
                'role_rows_fixed' => $roleFixed,
                'status_rows_fixed' => $statusFixed,
            ]);
        }
    }

    public function down(): void
    {
        // لا يوجد رجوع منطقي آمن - ما في طريقة نعرف مين كان فعلاً NULL قبل
        // هيك عشان نرجّعه، والقيمة الأصلية (NULL) كانت خطأ بيانات أصلاً
        // مش حالة مقصودة.
    }
};
