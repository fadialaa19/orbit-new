<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CheckAccountStatus
{
    public function handle(Request $request, Closure $next)
{
    // تشخيص مؤقت لمشكلة تسجيل الدخول عبر Google - أول ميدل وير بيشتغل على كل
    // طلب، عشان نلتقط حالة الجلسة قبل أي redirect محتمل من ميدل وير تاني.
    if ($request->is('admin/dashboard') || $request->is('dashboard/student') || $request->is('login')) {
        Log::info('[google-auth-debug] earliest middleware check', [
            'path' => $request->path(),
            'session_id' => $request->session()->getId(),
            'session_cookie_name' => config('session.cookie'),
            'has_session_cookie' => $request->hasCookie(config('session.cookie')),
            'guard_web_check' => Auth::guard('web')->check(),
            'guard_web_id' => Auth::guard('web')->id(),
        ]);
    }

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