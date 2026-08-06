<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsStudent
{
    // مجموعة routes الطالب (dashboard.*) محمية فقط بـ auth عام، فأي حساب
    // أدمن مسجّل دخول (يشارك نفس جدول users) كان يقدر يوصلها ويشوف محتوى
    // فارغ/خاطئ باسمه بدل ما يُعاد توجيهه للوحته الصحيحة.
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->role !== 'student') {
            return redirect('/admin/dashboard');
        }

        return $next($request);
    }
}
