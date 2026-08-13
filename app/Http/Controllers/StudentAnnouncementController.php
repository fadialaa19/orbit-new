<?php

namespace App\Http\Controllers;

use App\Models\Announcement;

class StudentAnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::active()->ordered()->get();

        return view('dashboard.announcements.index', compact('announcements'));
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
