<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        // إذا عطّل المدير العام خاصية تبديل اللغة، ما بدنا يضل أي أثر لجلسة
        // سابقة كانت محفوظة فيها en من قبل التعطيل - نفرض العربي دايماً
        // ونمسح القيمة المحفوظة حتى لو رجع يفعّلها لاحقاً تبلش نظيفة.
        if (!Setting::get('language_switch_enabled', true)) {
            $request->session()->forget('locale');
            App::setLocale('ar');
            \Carbon\Carbon::setLocale('ar');

            return $next($request);
        }

        $locale = $request->session()->get('locale', config('app.locale'));

        if (!in_array($locale, self::SUPPORTED, true)) {
            $locale = 'ar';
        }
        App::setLocale($locale);
        \Carbon\Carbon::setLocale($locale);

        return $next($request);
    }
}
