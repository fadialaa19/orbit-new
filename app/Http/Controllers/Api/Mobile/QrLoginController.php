<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\QrLoginSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * WhatsApp-Web-style cross-device login: the signed-out device creates a
 * session and shows `token` as a QR code while polling `status`; the
 * signed-in device scans it and calls `approve`, which mints a fresh Sanctum
 * token for that user and attaches it to the session for the waiting device
 * to pick up on its next poll. `auth_token` is readable exactly once - the
 * first successful `status` read after approval consumes it - so a QR code
 * can't be replayed to sign in twice.
 */
class QrLoginController extends Controller
{
    public function create(Request $request)
    {
        $session = QrLoginSession::create([
            'token' => Str::random(48),
            'status' => 'pending',
            'expires_at' => now()->addMinutes(3),
        ]);

        return response()->json([
            'token' => $session->token,
            'expires_at' => $session->expires_at->toIso8601String(),
        ]);
    }

    public function status(Request $request, string $token)
    {
        $session = QrLoginSession::where('token', $token)->first();

        if (!$session || $session->isExpired() || $session->status === 'consumed') {
            return response()->json(['status' => 'expired']);
        }

        if ($session->status === 'pending') {
            return response()->json(['status' => 'pending']);
        }

        // status === 'approved': hand back the token once, then consume it.
        $authToken = $session->auth_token;
        $user = $session->user;
        $session->update(['status' => 'consumed', 'auth_token' => null]);

        return response()->json([
            'status' => 'approved',
            'token' => $authToken,
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * Web-session counterpart to `status()`: instead of handing back a
     * bearer token, it logs the browser's session in directly once the
     * mobile app has approved the scan.
     */
    public function consumeWeb(Request $request, string $token)
    {
        $session = QrLoginSession::where('token', $token)->first();

        if (!$session || $session->isExpired() || $session->status === 'consumed') {
            return response()->json(['status' => 'expired']);
        }

        if ($session->status === 'pending') {
            return response()->json(['status' => 'pending']);
        }

        $user = $session->user;
        $session->update(['status' => 'consumed', 'auth_token' => null]);

        \Illuminate\Support\Facades\Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['status' => 'approved', 'redirect' => route('dashboard.student')]);
    }

    public function approve(Request $request, string $token)
    {
        $session = QrLoginSession::where('token', $token)->first();

        if (!$session || $session->isExpired() || $session->status !== 'pending') {
            return response()->json(['message' => 'رمز QR غير صالح أو منتهي الصلاحية.'], 410);
        }

        $user = $request->user();
        $authToken = $user->createToken('qr-paired-device')->plainTextToken;

        $session->update([
            'user_id' => $user->id,
            'status' => 'approved',
            'auth_token' => $authToken,
        ]);

        return response()->json(['message' => 'تم تسجيل الدخول على الجهاز الآخر بنجاح.']);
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
