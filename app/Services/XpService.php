<?php

namespace App\Services;

use App\Models\User;
use App\Models\XpTransaction;
use App\Notifications\StudentAlertNotification;
use Illuminate\Support\Facades\Log;

class XpService
{
    /**
     * Adjust a student's XP (positive to award, negative for an admin
     * deduction) and log an XpTransaction either way.
     *
     * $actor is the admin performing a manual adjustment; leave null for
     * system-triggered awards (referral, hourly, etc.).
     */
    public function award(User $user, int $amount, string $reason, ?User $actor = null): void
    {
        if ($amount === 0) {
            return;
        }

        $before = $user->xp;
        $clampedAmount = max($amount, -$before);
        if ($clampedAmount === 0) {
            return;
        }

        $user->increment('xp', $clampedAmount);
        $after = $user->fresh()->xp;

        XpTransaction::create([
            'user_id' => $user->id,
            'amount' => $clampedAmount,
            'reason' => $reason,
            'created_by' => $actor?->id,
        ]);

        Log::info("User ID {$user->id} XP changed by {$clampedAmount} ({$reason}). Total: {$after}");

        if ($actor) {
            $sign = $clampedAmount > 0 ? '+' : '';
            try {
                $user->notify(new StudentAlertNotification(
                    'تعديل على رصيد نقاطك',
                    "قامت الإدارة بتعديل رصيدك: {$sign}{$clampedAmount} XP ({$reason}). رصيدك الحالي: {$after} XP.",
                    route('dashboard.xp')
                ));
            } catch (\Exception $e) {
                Log::warning('Failed to notify student of manual XP adjustment: ' . $e->getMessage());
            }
        }
    }

    /**
     * Called after anything that could raise a referred student's profile
     * completion (profile save, document upload). Once they cross 50% for
     * the first time, their referrer finally gets the 25 XP for inviting
     * them - a deliberate delay so inviting empty/fake accounts earns
     * nothing until the invitee actually uses the platform.
     */
    public function checkReferralReward(User $referredUser): void
    {
        if (!$referredUser->referred_by || $referredUser->referral_reward_granted) {
            return;
        }

        if ($referredUser->calculateProfileCompletion() < 50) {
            return;
        }

        $referrer = User::find($referredUser->referred_by);

        if ($referrer) {
            $this->award($referrer, 25, "referral (invited user #{$referredUser->id} reached 50% profile completion)");
        }

        $referredUser->update(['referral_reward_granted' => true]);
    }
}
