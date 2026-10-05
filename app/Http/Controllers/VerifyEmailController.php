<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\VerifyEmailCodeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VerifyEmailController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    /**
     * الحساب المستهدف بالتفعيل: إما مستخدم مسجّل دخول فعلاً ووصل لصفحة محمية
     * قبل ما يفعّل إيميله (عبر EnsureEmailVerified)، أو حساب جديد لسا ما
     * سجّل دخول أصلاً وبنعرفه بس من الإيميل المحفوظ بالسيشين بعد التسجيل.
     */
    private function resolveTargetUser(Request $request): ?User
    {
        if (Auth::check()) {
            return Auth::user();
        }

        $email = $request->session()->get('verify_email');

        return $email ? User::where('email', $email)->first() : null;
    }

    public function showCodeForm(Request $request)
    {
        $user = $this->resolveTargetUser($request);

        if (!$user) {
            return redirect()->route('register');
        }

        if ($user->email_verified_at) {
            return redirect('/dashboard/student');
        }

        return view('auth.verify-email-code', ['email' => $user->email]);
    }

    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $this->resolveTargetUser($request);

        if (!$user) {
            return redirect()->route('register');
        }

        if ($user->email_verified_at) {
            return redirect('/dashboard/student');
        }

        if (!$user->verification_code_expires_at || now()->greaterThan($user->verification_code_expires_at)) {
            throw ValidationException::withMessages([
                'code' => ['انتهت صلاحية الرمز. اطلب رمزاً جديداً.'],
            ]);
        }

        if ($user->verification_attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'code' => ['تجاوزت عدد المحاولات المسموح بها. اطلب رمزاً جديداً.'],
            ]);
        }

        if (!$user->verification_code_hash || !Hash::check($request->string('code'), $user->verification_code_hash)) {
            $user->increment('verification_attempts');

            throw ValidationException::withMessages([
                'code' => ['الرمز غير صحيح.'],
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'verification_code_hash' => null,
            'verification_code_expires_at' => null,
            'verification_attempts' => 0,
        ])->save();

        $request->session()->forget('verify_email');

        if (!Auth::check()) {
            Auth::login($user, true);
        }
        $request->session()->regenerate();

        return redirect()->intended('/dashboard/student');
    }

    public function resendCode(Request $request)
    {
        $user = $this->resolveTargetUser($request);

        if (!$user) {
            return redirect()->route('register');
        }

        if ($user->email_verified_at) {
            return redirect('/dashboard/student');
        }

        $code = (string) random_int(100000, 999999);
        $user->forceFill([
            'verification_code_hash' => Hash::make($code),
            'verification_code_expires_at' => now()->addMinutes(15),
            'verification_attempts' => 0,
        ])->save();

        try {
            $user->notify(new VerifyEmailCodeNotification($code));
        } catch (\Exception $e) {
            Log::error('Failed to resend verification code to ' . $user->email . ': ' . $e->getMessage());
        }

        return back()->with('success', __('تم إرسال رمز جديد إلى بريدك الإلكتروني.'));
    }
}
