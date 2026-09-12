<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Setting;

class GuestAnnouncementController extends Controller
{
    /**
     * قائمة عامة بكل الإعلانات النشطة، بنفس فكرة صفحة الإعلانات جوا لوحة
     * الطالب بس بدون ما تحتاج تسجيل دخول - حتى يقدر أي زائر يتابع أخبار
     * Orbit من الواجهة الرئيسية مباشرة.
     */
    public function index()
    {
        abort_unless(Setting::get('announcements_enabled', true), 404);

        $announcements = Announcement::active()->ordered()->get();

        return view('guest.announcements.index', compact('announcements'));
    }

    /**
     * صفحة إعلان عامة قابلة للمشاركة مع أي زائر (حتى لو ما عنده حساب) - نفس
     * الرابط يشتغل للجميع، والمحتوى يظهر كامل دايماً. الرابط الداخلي المرفق
     * بالإعلان (link_url) هو الشي الوحيد المحجوب عن الزائر غير المسجّل، بنفس
     * فكرة زر "التقديم" بصفحة المنحة العامة.
     */
    public function show(Announcement $announcement)
    {
        abort_unless(Setting::get('announcements_enabled', true), 404);
        abort_unless($announcement->is_active, 404);
        abort_if($announcement->registration_deadline?->isPast(), 404);

        $announcement->increment('views_count');

        $isLoggedInStudent = auth()->check() && auth()->user()->role === 'student';

        $related = Announcement::active()
            ->where('id', '!=', $announcement->id)
            ->inRandomOrder()
            ->limit(10)
            ->get();

        return view('guest.announcements.show', compact('announcement', 'related', 'isLoggedInStudent'));
    }
}
