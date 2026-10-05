<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Meet;
use App\Models\MeetReservation;
use App\Models\User;
use App\Notifications\MeetReminderNotification;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminMeetController extends Controller
{
    public function index()
    {
        $meets = Meet::withCount([
            'reservations',
            'reservations as attended_count' => fn ($q) => $q->where('attended', true),
            'reservations as attended_full_count' => fn ($q) => $q->where('attended_full', true),
        ])->latest('scheduled_at')->paginate(15);
        $students = User::where('role', 'student')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.meets.index', compact('meets', 'students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'meet_link' => 'required|url|max:1000',
            'scheduled_at' => 'required|date',
            'xp_reward' => 'required|integer|min:0|max:100000',
            'cover_image' => 'nullable|image|max:4096',
        ]);

        $validated['cover_image'] = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('meets', 'public')
            : null;
        $validated['created_by'] = Auth::id();

        Meet::create($validated);

        return back()->with('success', __('تم إنشاء اللقاء بنجاح.'));
    }

    public function update(Request $request, Meet $meet)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'meet_link' => 'required|url|max:1000',
            'scheduled_at' => 'required|date',
            'xp_reward' => 'required|integer|min:0|max:100000',
            'status' => 'required|in:scheduled,completed,cancelled',
            'cover_image' => 'nullable|image|max:4096',
        ]);

        if ($request->hasFile('cover_image')) {
            if ($meet->getRawOriginal('cover_image')) {
                Storage::disk('public')->delete($meet->getRawOriginal('cover_image'));
            }
            $validated['cover_image'] = $request->file('cover_image')->store('meets', 'public');
        } else {
            unset($validated['cover_image']);
        }

        $meet->update($validated);

        return back()->with('success', __('تم تحديث اللقاء بنجاح.'));
    }

    public function destroy(Meet $meet)
    {
        if ($meet->getRawOriginal('cover_image')) {
            Storage::disk('public')->delete($meet->getRawOriginal('cover_image'));
        }

        $meet->delete();

        return back()->with('success', __('تم حذف اللقاء وكل حجوزاته نهائياً.'));
    }

    /**
     * قائمة الحاجزين للقاء معيّن، عشان الأدمن يعلّم الحضور يدوياً بعد ما
     * يراجع قائمة المشاركين الفعلية من منصة الاجتماع (Zoom/Meet).
     */
    public function reservations(Meet $meet)
    {
        $reservations = $meet->reservations()->with('user:id,name,email')->latest()->get();

        return view('admin.meets.reservations', compact('meet', 'reservations'));
    }

    public function sendReminder(Request $request, Meet $meet)
    {
        $validated = $request->validate([
            'audience' => 'required|in:all,selected',
            'student_ids' => 'required_if:audience,selected|array|min:1',
            'student_ids.*' => 'integer|distinct|exists:users,id',
        ], [
            'student_ids.required_if' => 'اختر طالبًا واحدًا على الأقل.',
            'student_ids.min' => 'اختر طالبًا واحدًا على الأقل.',
        ]);

        $students = User::where('role', 'student')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->when($validated['audience'] === 'selected', function ($query) use ($validated) {
                $query->whereIn('id', $validated['student_ids']);
            })
            ->get();

        if ($students->isEmpty()) {
            return back()->with('error', __('لا يوجد طلاب لديهم بريد إلكتروني ضمن الاختيار.'));
        }

        foreach ($students as $student) {
            $student->notify(new MeetReminderNotification($meet));
        }

        return back()->with('success', "تم إرسال التذكير إلى {$students->count()} طالب.");
    }

    /**
     * تعليم حضور حاجز معيّن. لما تصير "حضر للنهاية" لأول مرة، بتتحط نقاط
     * الـ XP تبع اللقاء تلقائياً - وما بتتكرر لو الأدمن رجع عدّل الحالة.
     */
    public function updateAttendance(Request $request, MeetReservation $reservation, XpService $xpService)
    {
        $validated = $request->validate([
            'attended' => 'nullable|boolean',
            'attended_full' => 'nullable|boolean',
        ]);

        $attendedFull = (bool) ($validated['attended_full'] ?? false);
        // "حضر للنهاية" بالضرورة يعني "حضر" - ما في داعي نطلب الاثنين
        // ككل واحد لحاله بالنموذج.
        $attended = (bool) ($validated['attended'] ?? false) || $attendedFull;

        $reservation->update([
            'attended' => $attended,
            'attended_full' => $attendedFull,
        ]);

        if ($attendedFull && !$reservation->xp_awarded) {
            $meet = $reservation->meet;
            if ($meet->xp_reward > 0) {
                $xpService->award($reservation->user, $meet->xp_reward, 'حضور لقاء: ' . $meet->title);
            }
            $reservation->update(['xp_awarded' => true]);
        }

        return back()->with('success', __('تم تحديث حالة الحضور.'));
    }
}
