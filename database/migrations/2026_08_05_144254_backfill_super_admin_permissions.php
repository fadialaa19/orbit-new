<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * تصحيح حسابات المدير العام الموجودة مسبقاً: مصفوفة الصلاحيات المخزّنة
     * كانت تُبنى من قائمة قديمة بالكنترولر ناقصة (scholarships-view,
     * staff-accounts, export-reports)، فبنعيد ضبطها لكل الصفحات الحالية.
     */
    public function up(): void
    {
        $all = [
            'dashboard', 'scholarships', 'scholarships-view', 'students', 'applications',
            'support', 'communities', 'official-documents', 'announcements', 'contacts',
            'xp', 'staff-accounts', 'export-reports', 'admins',
        ];

        User::where('role', 'super_admin')->update(['permissions' => json_encode($all)]);
    }

    public function down(): void
    {
        // لا يوجد رجوع منطقي - القيم القديمة الناقصة كانت خطأ أصلاً
    }
};
