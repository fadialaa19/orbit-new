<?php

namespace Tests\Concerns;

use App\Models\User;

/**
 * `actingAs($user, 'sanctum')` doesn't play well with this app's Sanctum
 * setup in tests (the RequestGuard resolution doesn't stick across the
 * kernel dispatch the way it does for the default session guard), so mobile
 * API tests authenticate with a real issued token instead - which is also a
 * more faithful simulation of how the Flutter app actually authenticates.
 */
trait ActsAsMobileUser
{
    protected function withMobileAuth(User $user): static
    {
        $token = $user->createToken('test')->plainTextToken;

        return $this->withHeader('Authorization', "Bearer {$token}");
    }
}
