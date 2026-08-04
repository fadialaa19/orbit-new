<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffNotificationController extends Controller
{
    public function latest()
    {
        $member = Auth::guard('staff')->user();

        // نستغل نفس نداء الـ polling الدوري (كل 30 ثانية) عشان نحدّث "آخر
        // ظهور" بدل ما نضيف endpoint منفصل بس لهيك الغرض
        $member->update(['last_seen_at' => now()]);

        $notifications = StaffNotification::where('staff_member_id', $member->id)
            ->latest()
            ->limit(15)
            ->get();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => StaffNotification::where('staff_member_id', $member->id)->unread()->count(),
        ]);
    }

    public function markRead(Request $request)
    {
        $member = Auth::guard('staff')->user();

        StaffNotification::where('staff_member_id', $member->id)->unread()->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }
}
