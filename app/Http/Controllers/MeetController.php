<?php

namespace App\Http\Controllers;

use App\Models\Meet;
use App\Models\MeetReservation;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MeetController extends Controller
{
    /**
     * قائمة عامة باللقاءات القادمة - قابلة للمشاركة والتصفح بدون تسجيل
     * دخول، رابط الانضمام الفعلي نفسه بيضل مخفي لحد ما الطالب يحجز مقعد.
     */
    public function index()
    {
        abort_unless(Setting::get('meets_enabled', true), 404);

        $meets = Meet::upcoming()->withCount('reservations')->paginate(9);

        return view('guest.meets.index', compact('meets'));
    }

    public function show(Meet $meet)
    {
        abort_unless(Setting::get('meets_enabled', true), 404);

        $meet->loadCount('reservations');
        $reservation = $meet->reservationFor(Auth::user());

        return view('guest.meets.show', compact('meet', 'reservation'));
    }

    public function reserve(Request $request, Meet $meet)
    {
        abort_unless(Setting::get('meets_enabled', true), 404);

        if ($meet->status !== 'scheduled') {
            return back()->with('error', __('هذا اللقاء لم يعد متاحاً للحجز.'));
        }

        MeetReservation::firstOrCreate([
            'meet_id' => $meet->id,
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', __('تم حجز مقعدك بنجاح! رابط الانضمام صار ظاهر تحت.'));
    }

    public function cancelReservation(Meet $meet)
    {
        MeetReservation::where('meet_id', $meet->id)
            ->where('user_id', Auth::id())
            ->delete();

        return back()->with('success', __('تم إلغاء حجزك لهذا اللقاء.'));
    }
}
