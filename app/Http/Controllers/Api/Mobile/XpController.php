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
        $request->validate(['active' => 'sometimes|boolean']);
        $user = $xpService->heartbeat($request->user(), $request->boolean('active', true));

        return response()->json(['success' => true, 'total_time_spent_seconds' => $user->total_time_spent_seconds]);
    }
}
