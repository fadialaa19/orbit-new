<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckPermission
{
    public function handle(Request $request, Closure $next, ...$permissions)
    {
        $user = auth()->user();

        // 1. التأكد أن المستخدم مسجل دخول ومثبت كآدمن
        if (!$user) {
            // تشخيص مؤقت - نفس السبب المذكور بـ GoogleAuthController. لو هاد
            // السجل ظهر بنفس ثانية سجل "login complete" ببرقم جلسة مختلف،
            // معناها الكوكي نفسها مش وصلت/انعرفت صح بالطلب الجاي.
            Log::info('[google-auth-debug] CheckPermission saw no authenticated user', [
                'session_id' => $request->session()->getId(),
                'session_cookie_name' => config('session.cookie'),
                'has_session_cookie' => $request->hasCookie(config('session.cookie')),
                'path' => $request->path(),
            ]);

            return redirect()->route('login');
        }

        // 2. إذا كان مدير عام (super_admin) يمر تلقائياً بدون فحص
        if ($user->role === 'super_admin') {
            return $next($request);
        }

        // 3. فحص إذا كان يمتلك أياً من الصلاحيات المطلوبة داخل المصفوفة (قد يُمرَّر أكثر
        // من مفتاح صلاحية واحد، مثلاً "communities,support"، حتى تبقى الصلاحية القديمة
        // الأشمل "support" فاتحة الوصول لمن يملكها، مع إتاحة تخصيص أدق لاحقاً)
        if ($user->permissions && array_intersect($permissions, $user->permissions)) {
            return $next($request);
        }

        // إذا لم يكن يمتلك الصلاحية، امنعه فوراً
        abort(403, 'عذراً، لا تمتلك صلاحية للوصول إلى هذه الصفحة.');
    }
}