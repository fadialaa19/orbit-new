<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckAccountStatus
{
    public function handle(Request $request, Closure $next)
{
    // مهم: استخدام Auth::guard('web') صراحة وليس Auth::check()/Auth::id() بدون
    // تحديد الحارس - لأنه لما ميدل وير auth:staff (بمسارات /staff) ينجح
    // بمصادقة موظف، بينادي Auth::shouldUse('staff') يلي بيغيّر الحارس
    // الافتراضي مؤقتاً لبقية الطلب بالكامل، فلو استخدمنا Auth::check() هون
    // بيفحص حساب الموظف (على جدول staff_members) بدل حساب الأدمن/الطالب
    // (جدول users) ويطلعه غلط دايماً تقريباً ويسجّله خروج بالخطأ.
    if (Auth::guard('web')->check()) {
        // جلب بيانات المستخدم طازجة من قاعدة البيانات
        $user = \App\Models\User::find(Auth::guard('web')->id());

        if (!$user || $user->status !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'تم تعطيل حسابك تلقائياً.');
        }
    }

    return $next($request);
}
}