<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffDirectMessage;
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
            // شارات السايدبار: عدد المنشنات الغير مقروءة بشات الفريق، وعدد
            // الرسائل الخاصة الغير مقروءة عبر كل المحادثات (من جدول الرسائل
            // نفسه لأنه المصدر الحقيقي لحالة "مقروءة" فيها، مش جدول الإشعارات).
            'mention_count' => StaffNotification::where('staff_member_id', $member->id)->unread()->where('type', 'team_mention')->count(),
            'dm_count' => StaffDirectMessage::where('recipient_id', $member->id)->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(Request $request)
    {
        $member = Auth::guard('staff')->user();

        StaffNotification::where('staff_member_id', $member->id)->unread()->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }
}
