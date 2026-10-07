<?php

namespace App\Services;

use App\Models\User;
use App\Models\XpTransaction;
use App\Notifications\StudentAlertNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Setting;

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
     * completion (profile save, document upload). Once they reach 100% for
     * the first time, their referrer finally gets the 25 XP for inviting
     * them - a deliberate delay so inviting empty/fake accounts earns
     * nothing until the invitee actually uses the platform.
     */
    public function checkReferralReward(User $referredUser): void
    {
        if (!$referredUser->referred_by || $referredUser->referral_reward_granted) {
            return;
        }

        DB::transaction(function () use ($referredUser) {
            $invitee = User::whereKey($referredUser->id)->lockForUpdate()->firstOrFail();
            if ($invitee->referral_reward_granted || $invitee->calculateProfileCompletion() < 100) return;
            $referrer = User::whereKey($invitee->referred_by)->lockForUpdate()->first();
            if (!$referrer || $referrer->id === $invitee->id || $referrer->role !== 'student') return;
            $this->award($referrer, 25, "referral (invited user #{$invitee->id} reached 100% profile completion)");
            $invitee->update(['referral_reward_granted' => true]);
        });
    }

    public function heartbeat(User $user, bool $active = true): User
    {
        return DB::transaction(function () use ($user, $active) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (!$active) { $user->xp_last_heartbeat_at = null; $user->save(); return $user; }
            $elapsed = $user->xp_last_heartbeat_at ? max(0, (int) $user->xp_last_heartbeat_at->diffInSeconds(now(), false)) : 0;
            // Heartbeats are sent every 30s by visible, recently active tabs.
            // A disconnected/hidden tab cannot credit an entire idle interval.
            if ($elapsed > 75) $elapsed = 0;
            $user->total_time_spent_seconds = (int) $user->total_time_spent_seconds + $elapsed;
            $user->xp_last_heartbeat_at = now();
            $earned = 0;
            $reward = (int) Setting::get('xp_interval_reward', 25);
            if (Setting::get('xp_enabled', true)) {
                $interval = max(60, (int) Setting::get('xp_interval_seconds', 3600));
                $user->xp_active_seconds = (int) $user->xp_active_seconds + $elapsed;
                $earned = intdiv($user->xp_active_seconds, $interval);
                $user->xp_active_seconds %= $interval;
            }
            $user->save();
            if ($earned && $reward) $this->award($user, $earned * $reward, 'time on site');
            return $user;
        });
    }
}
