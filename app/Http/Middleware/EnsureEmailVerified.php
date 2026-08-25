<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Staff accounts are created internally by a trusted admin, not via
        // public self-registration, so they're never subject to the
        // email-ownership check this middleware exists to enforce.
        $staffRoles = ['super_admin', 'scholarship_admin', 'support_admin'];
        if ($user && in_array($user->role, $staffRoles, true)) {
            return $next($request);
        }

        if ($user && empty($user->email_verified_at)) {
            Log::info('[email-verify-debug] blocked unverified user', [
                'user_id' => $user->id,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'path' => $request->path(),
            ]);

            // مهم: لازم نسجّله خروج صراحة هون قبل ما نوجّهه لـ /login. صفحة
            // /login محمية بـ middleware('guest')، فلو ما سجّلناه خروج
            // وبعده لسا مسجّل دخول لما يوصل /login، غارد guest بيشتغل وبيوجهه
            // فوراً لـ / (الصفحة الرئيسية) بدل ما يشوف رسالة الخطأ - وهيك
            // كانت بتضيع الرسالة وبيحس المستخدم إنه رجع عالرئيسية بدون سبب.
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'حسابك غير مفعل بعد. يرجى تفعيل البريد الإلكتروني.',
            ]);
        }

        return $next($request);
    }
}

