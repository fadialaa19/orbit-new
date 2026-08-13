<?php

namespace App\Http\Controllers;

use App\Models\Announcement;

class StudentAnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::active()->ordered()->get();

        // أول إعلان بترتيب $announcements->ordered() (اللي الأدمن بيتحكم فيه عبر
        // sort_order) بيصير "الإعلان المميّز" بأعلى الصفحة بشكل بارز؛ الباقي
        // يظهر كقائمة تحته.
        $featured = $announcements->first();
        $rest = $announcements->skip(1)->values();

        return view('dashboard.announcements.index', compact('featured', 'rest'));
    }

    public function show(Announcement $announcement)
    {
        abort_unless($announcement->is_active, 404);

        $announcement->increment('views_count');

        $related = Announcement::active()
            ->where('id', '!=', $announcement->id)
            ->ordered()
            ->limit(3)
            ->get();

        return view('dashboard.announcements.show', compact('announcement', 'related'));
    }
}
