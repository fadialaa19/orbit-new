<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Setting;

class StudentAnnouncementController extends Controller
{
    public function index()
    {
        abort_unless(Setting::get('announcements_enabled', true), 404);

        $announcements = Announcement::active()->ordered()->get();

        return view('dashboard.announcements.index', compact('announcements'));
    }

    public function show(Announcement $announcement)
    {
        abort_unless(Setting::get('announcements_enabled', true), 404);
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
