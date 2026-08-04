<?php

namespace App\Services;

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;

/**
 * Stateless counterpart to Auth\GoogleAuthController::handleGoogleCallback for
 * native mobile sign-in: the Flutter app gets a Google OAuth access token
 * on-device (via google_sign_in) and posts it here instead of following the
 * web redirect flow, which assumes a browser + session.
 *
 * Deliberately mirrors the exact same upsert-by-email rules as the web
 * callback (auto-verify email, random unusable password for new accounts)
 * so a student's account behaves identically regardless of which client
 * they used to sign in with Google.
 */
class GoogleTokenAuthService
{
    public function authenticate(string $accessToken): User
    {
        $googleUser = Socialite::driver('google')->stateless()->userFromToken($accessToken);

        $email = $googleUser->getEmail();
        if (!$email) {
            throw new \RuntimeException('حساب Google لا يحتوي على بريد إلكتروني.');
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: ($googleUser->getNickname() ?: 'Google User'),
                'email' => $email,
                'password' => bcrypt(bin2hex(random_bytes(16))),
                'email_verified_at' => now(),
            ]);
        } elseif (empty($user->email_verified_at)) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }
}
