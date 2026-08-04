<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleTokenAuthService;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Token-based (Sanctum) counterpart to the session-based AuthController used
 * by the website. Business rules (account-status gate, mandatory email
 * verification before dashboard access, referral/campaign XP gift) are kept
 * identical - only the transport changes from a session cookie to a bearer
 * token, since the mobile app has no browser session to rely on.
 */
class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'country' => ['nullable', 'string', 'max:255'],
            'field' => ['nullable', 'string', 'max:255'],
            'high_school_gpa' => ['nullable', 'numeric', 'min:0', 'max:100'],
            // The web flow captures these from `GET /register?ref=&campaign_gift=1`
            // session state (set by clicking a referral/campaign link in a browser).
            // The mobile app has no equivalent session, so it passes them explicitly
            // if it captured a referral code some other way (e.g. deep link).
            'referrer_id' => ['nullable', 'integer', 'exists:users,id'],
            'campaign_gift' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'country' => $data['country'] ?? null,
            'field_of_study' => $data['field'] ?? null,
            'high_school_gpa' => $data['high_school_gpa'] ?? null,
            'referred_by' => $data['referrer_id'] ?? null,
            'xp' => 0,
            'email_verified_at' => null,
        ]);

        if (!empty($data['campaign_gift'])) {
            $xpAmount = Setting::get('campaign_banner_xp_gift');
            if ($xpAmount && !empty($data['high_school_gpa'])) {
                (new XpService())->award($user, (int) $xpAmount, 'هدية تسجيل بانر الحملة');
            }
        }

        try {
            $user->notify(new \App\Notifications\VerifyEmailSignedUrlNotification($user));
        } catch (\Exception $e) {
            Log::error('Failed to send verification email to ' . $user->email . ': ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'تم إنشاء الحساب بنجاح. يرجى تفعيل بريدك الإلكتروني قبل تسجيل الدخول.',
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            Log::warning('Failed mobile login attempt for: ' . $credentials['email']);
            throw ValidationException::withMessages([
                'email' => ['البيانات المدخلة غير صحيحة.'],
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['هذا الحساب معطل. يرجى التواصل مع الإدارة.'],
            ]);
        }

        $staffRoles = ['super_admin', 'scholarship_admin', 'support_admin'];
        if (!in_array($user->role, $staffRoles, true) && empty($user->email_verified_at)) {
            throw ValidationException::withMessages([
                'email' => ['حسابك غير مفعل بعد. يرجى تفعيل البريد الإلكتروني.'],
            ]);
        }

        Log::info('User logged in (mobile): ' . $user->email);

        return $this->respondWithToken($user, $request->input('device_name', 'mobile'));
    }

    public function google(Request $request, GoogleTokenAuthService $googleAuth)
    {
        $request->validate([
            'access_token' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $user = $googleAuth->authenticate($request->access_token);
        } catch (\Throwable $e) {
            Log::error('Mobile Google sign-in failed: ' . $e->getMessage());

            return response()->json([
                'message' => 'تعذر تسجيل الدخول عبر Google. حاول مرة أخرى.',
            ], 422);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'message' => 'هذا الحساب معطل. يرجى التواصل مع الإدارة.',
            ], 403);
        }

        return $this->respondWithToken($user, $request->input('device_name', 'mobile'));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'تم تسجيل الخروج بنجاح.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->formatUser($request->user())]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Exception $e) {
            Log::error('Failed to send password reset email (mobile): ' . $e->getMessage());

            return response()->json(['message' => 'تعذّر إرسال رابط الاستعادة حالياً، يرجى المحاولة لاحقاً.'], 500);
        }

        return $status === Password::RESET_LINK_SENT
            ? response()->json(['message' => 'تم إرسال رابط استعادة كلمة المرور إلى بريدك الإلكتروني.'])
            : response()->json(['message' => __($status)], 422);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                // Any password reset invalidates all previously issued mobile
                // tokens - same spirit as regenerating the web session.
                $user->tokens()->delete();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'تم تغيير كلمة المرور بنجاح، يمكنك تسجيل الدخول الآن.'])
            : response()->json(['message' => __($status)], 422);
    }

    private function respondWithToken(User $user, string $deviceName)
    {
        $token = $user->createToken($deviceName ?: 'mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'xp' => $user->xp,
            'level' => (int) floor(($user->xp ?? 0) / 1000) + 1,
            'profile_completion' => $user->profile_completion,
            'email_verified' => !empty($user->email_verified_at),
        ];
    }
}
