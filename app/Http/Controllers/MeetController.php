<?php

namespace App\Http\Controllers;

use App\Models\Meet;
use App\Models\MeetReservation;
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
        $meets = Meet::upcoming()->withCount('reservations')->paginate(9);

        return view('guest.meets.index', compact('meets'));
    }

    public function show(Meet $meet)
    {
        $meet->loadCount('reservations');
        $reservation = $meet->reservationFor(Auth::user());

        return view('guest.meets.show', compact('meet', 'reservation'));
    }

    public function reserve(Request $request, Meet $meet)
    {
        if ($meet->status !== 'scheduled') {
            return back()->with('error', 'هذا اللقاء لم يعد متاحاً للحجز.');
        }

        MeetReservation::firstOrCreate([
            'meet_id' => $meet->id,
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'تم حجز مقعدك بنجاح! رابط الانضمام صار ظاهر تحت.');
    }

    public function cancelReservation(Meet $meet)
    {
        MeetReservation::where('meet_id', $meet->id)
            ->where('user_id', Auth::id())
            ->delete();

        return back()->with('success', 'تم إلغاء حجزك لهذا اللقاء.');
    }
}
