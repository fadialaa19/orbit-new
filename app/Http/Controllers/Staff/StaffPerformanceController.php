<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;

class StaffPerformanceController extends Controller
{
    public function index()
    {
        $members = StaffMember::whereIn('staff_role', ['employee', 'manager', 'monitor'])
            ->with('assignedTasks')
            ->get()
            ->map(function (StaffMember $member) {
                $tasks = $member->assignedTasks;

                $approved = $tasks->where('status', 'approved');
                $onTime = $approved->filter(fn ($t) => $t->approved_at && $t->approved_at->lte($t->deadline_at));
                $lateApproved = $approved->count() - $onTime->count();
                $currentlyLate = $tasks->filter(fn ($t) => $t->is_late)->count();

                $avgTurnaroundHours = $approved->isNotEmpty()
                    ? round($approved->avg(fn ($t) => $t->created_at->diffInHours($t->approved_at)), 1)
                    : null;

                $score = ($onTime->count() * 10) - ($lateApproved * 5) - ($currentlyLate * 3);

                return [
                    'member' => $member,
                    'total' => $tasks->count(),
                    'approved' => $approved->count(),
                    'on_time' => $onTime->count(),
                    'late_approved' => $lateApproved,
                    'currently_late' => $currentlyLate,
                    'avg_turnaround_hours' => $avgTurnaroundHours,
                    'score' => $score,
                ];
            })
            ->sortByDesc('score')
            ->values();

        return view('staff.performance', compact('members'));
    }
}
