<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMeeting;
use App\Models\StaffMember;
use App\Notifications\StaffMeetingCancelled;
use App\Notifications\StaffMeetingScheduled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffMeetingController extends Controller
{
    public function index()
    {
        $member = Auth::guard('staff')->user();

        $meetings = StaffMeeting::with(['creator', 'attendees'])
            ->visibleTo($member->id)
            ->orderBy('scheduled_at')
            ->get()
            ->partition(fn ($m) => !$m->is_cancelled && $m->scheduled_at->isFuture());

        $upcoming = $meetings[0]->sortBy('scheduled_at');
        $past = $meetings[1]->sortByDesc('scheduled_at');

        $members = StaffMember::where('status', 'active')->where('id', '!=', $member->id)->orderBy('name')->get();

        return view('staff.meetings.index', compact('upcoming', 'past', 'members'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'scheduled_at' => 'required|date|after:now',
            'attendees' => 'required|array|min:1',
            'attendees.*' => 'exists:staff_members,id',
        ]);

        $member = Auth::guard('staff')->user();

        $meeting = StaffMeeting::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'scheduled_at' => $validated['scheduled_at'],
            'meet_code' => $this->generateCode(),
            'created_by' => $member->id,
        ]);

        $attendeeIds = array_unique(array_merge($validated['attendees'], [$member->id]));
        $meeting->attendees()->sync($attendeeIds);

        foreach ($meeting->attendees as $attendee) {
            if ($attendee->id === $member->id) {
                continue;
            }
            try {
                $attendee->notify(new StaffMeetingScheduled($meeting));
            } catch (\Throwable $e) {
                \Log::warning('Meeting invite email failed for member #' . $attendee->id . ': ' . $e->getMessage());
            }
        }

        return redirect()->route('staff.meetings.index')->with('success', 'تم جدولة الاجتماع وإرسال الدعوات بالإيميل.');
    }

    public function destroy(StaffMeeting $meeting)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($meeting->created_by === $member->id, 403);

        $meeting->update(['cancelled_at' => now()]);

        foreach ($meeting->attendees as $attendee) {
            if ($attendee->id === $member->id) {
                continue;
            }
            try {
                $attendee->notify(new StaffMeetingCancelled($meeting));
            } catch (\Throwable $e) {
                \Log::warning('Meeting cancellation email failed for member #' . $attendee->id . ': ' . $e->getMessage());
            }
        }

        return redirect()->route('staff.meetings.index')->with('success', 'تم إلغاء الاجتماع وإشعار المدعوين.');
    }

    private function generateCode(): string
    {
        $part = fn (int $len) => collect(range(1, $len))->map(fn () => chr(random_int(97, 122)))->implode('');

        return $part(3) . '-' . $part(4) . '-' . $part(3);
    }
}
