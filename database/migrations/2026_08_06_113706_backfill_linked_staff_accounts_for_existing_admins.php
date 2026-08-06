<?php

use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * كل حسابات الأدمن الموجودة مسبقاً (قبل هذا التعديل) ما كان عندها حساب
     * موظف مرتبط تلقائياً. نفس منطق AdminAdminController::ensureLinkedStaffAccount()
     * مطبّق هون كمرة واحدة لتغطية الحسابات الموجودة أصلاً.
     */
    public function up(): void
    {
        $admins = User::whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin'])->get();

        foreach ($admins as $admin) {
            if (StaffMember::where('linked_admin_user_id', $admin->id)->exists()) {
                continue;
            }

            $existing = StaffMember::whereNull('linked_admin_user_id')->where('email', $admin->email)->first();
            if ($existing) {
                $existing->update(['linked_admin_user_id' => $admin->id]);
                continue;
            }

            StaffMember::create([
                'name' => $admin->name,
                'email' => $admin->email,
                'password' => Str::random(40),
                'job_title' => $admin->job_title,
                'staff_role' => 'manager',
                'status' => 'active',
                'linked_admin_user_id' => $admin->id,
            ]);
        }
    }

    public function down(): void
    {
        // لا يوجد رجوع منطقي آمن - قد تكون هذه الحسابات استُخدمت فعلياً بعد الإنشاء
    }
};
