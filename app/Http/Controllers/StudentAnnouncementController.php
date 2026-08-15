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
}
