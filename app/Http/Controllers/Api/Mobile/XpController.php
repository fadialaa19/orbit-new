<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Services\XpService;
use Illuminate\Http\Request;

/**
 * JSON equivalent of StudentDashboardController::xp/xpHeartbeat - identical
 * level math and server-clamped elapsed-time accounting (anti-cheat).
 */
class XpController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $currentLevel = (int) floor($user->xp / 1000) + 1;
        $xpInCurrentLevel = $user->xp % 1000;
        $xpRemaining = 1000 - $xpInCurrentLevel;
        $progressPercentage = ($xpInCurrentLevel / 1000) * 100;

        $transactions = $user->xpTransactions()->with('admin:id,name')->latest()->paginate(15);

        return response()->json([
            'xp' => $user->xp,
            'level' => $currentLevel,
            'xp_in_current_level' => $xpInCurrentLevel,
            'xp_remaining' => $xpRemaining,
            'progress_percentage' => $progressPercentage,
            'transactions' => $transactions->items(),
            'pagination' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'total' => $transactions->total(),
            ],
        ]);
    }

    public function heartbeat(Request $request, XpService $xpService)
    {
        $user = $request->user();
        $now = now();

        $elapsed = $user->xp_last_heartbeat_at
            ? min((int) $now->diffInSeconds($user->xp_last_heartbeat_at, true), 400)
            : 0;

        $user->xp_active_seconds = max(0, (int) $user->xp_active_seconds + $elapsed);
        $user->total_time_spent_seconds = (int) $user->total_time_spent_seconds + $elapsed;
        $user->xp_last_heartbeat_at = $now;

        $hoursEarned = intdiv($user->xp_active_seconds, 3600);
        if ($hoursEarned > 0) {
            $user->xp_active_seconds -= $hoursEarned * 3600;
        }
        $user->save();

        if ($hoursEarned > 0) {
            $xpService->award($user, $hoursEarned * 25, 'time on site');
        }

        return response()->json(['success' => true, 'total_time_spent_seconds' => $user->total_time_spent_seconds]);
    }
}
