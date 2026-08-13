<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * هاد الإيميل هو أصلاً حساب المالك الموجود ضمن PROTECTED_ADMIN_EMAILS -
     * فعلى الأرجح موجود مسبقاً بقاعدة بيانات الإنتاج كحساب super_admin ظاهر
     * عادي. الهدف هون إخفاؤه فقط (is_hidden = true) بدون المساس بأي بيانات
     * ثانية فيه. لو ما كان موجوداً أصلاً (بيئة تطوير محلية مثلاً)، ننشئه من
     * الصفر بكلمة مرور عشوائية مؤقتة أبداً ما تُستخدم فعلياً - صاحب الحساب
     * لازم يستخدم "نسيت كلمة المرور" لتعيين كلمة مرور حقيقية بنفسه، حتى ما
     * تضل أي كلمة مرور فعلية مكتوبة بالكود بتاريخ git للأبد.
     */
    public function up(): void
    {
        $existing = DB::table('users')->where('email', 'fadialaa@gmail.com')->first();

        if ($existing) {
            DB::table('users')->where('id', $existing->id)->update([
                'is_hidden' => true,
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('users')->insert([
            'name' => 'Fadi Alaa',
            'email' => 'fadialaa@gmail.com',
            'password' => Hash::make(Str::random(40)),
            'role' => 'super_admin',
            'status' => 'active',
            'is_hidden' => true,
            'show_on_team' => false,
            'permissions' => json_encode([
                'dashboard', 'scholarships', 'scholarships-view', 'students', 'applications',
                'support', 'communities', 'official-documents', 'announcements', 'contacts',
                'xp', 'staff-accounts', 'export-reports', 'financial-reports', 'admins',
            ]),
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // ما منحذف الحساب أبداً بالـ down() - لو كان موجود مسبقاً (حساب
        // المالك الحقيقي)، رجوعه ظاهر بس هو التصرف الآمن؛ الحذف كان بيمسح
        // حساب حقيقي لأدمن أساسي بالخطأ.
        DB::table('users')->where('email', 'fadialaa@gmail.com')->update(['is_hidden' => false]);
    }
};
