<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * JSON-aware Sanctum equivalent of the web CheckAccountStatus + EnsureEmailVerified
 * middleware combo. The web versions redirect to the login page on failure, which
 * doesn't make sense for a token-authenticated mobile client - this returns a 401/403
 * JSON body instead so the app can react (clear token, show a message) without
 * having to parse an HTML redirect response.
 */
class EnsureApiAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->status !== 'active') {
            if ($user) {
                $user->currentAccessToken()?->delete();
            }

            return response()->json([
                'message' => 'تم تعطيل حسابك. يرجى التواصل مع الإدارة.',
            ], 401);
        }

        $staffRoles = ['super_admin', 'scholarship_admin', 'support_admin'];
        if (!in_array($user->role, $staffRoles, true) && empty($user->email_verified_at)) {
            return response()->json([
                'message' => 'حسابك غير مفعل بعد. يرجى تفعيل البريد الإلكتروني.',
            ], 403);
        }

        return $next($request);
    }
}
