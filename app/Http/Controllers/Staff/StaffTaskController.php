<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffTaskController extends Controller
{
    public function index()
    {
        $member = Auth::guard('staff')->user();

        $tasks = StaffTask::forAssignee($member->id)
            ->with('assigner')
            ->latest('deadline_at')
            ->get();

        return view('staff.tasks.index', compact('tasks'));
    }

    public function show(StaffTask $task)
    {
        $this->abortUnlessOwner($task);

        return view('staff.tasks.show', compact('task'));
    }

    public function submit(Request $request, StaffTask $task)
    {
        $this->abortUnlessOwner($task);

        if (in_array($task->status, ['submitted', 'approved'])) {
            abort(422, 'هذه المهمة مُسلَّمة بالفعل.');
        }

        $validated = $request->validate([
            'submission_note' => 'nullable|string|max:1000',
            'submission_file' => 'nullable|file|max:5120',
        ]);

        if ($request->hasFile('submission_file')) {
            $validated['submission_file'] = $request->file('submission_file')->store('staff_tasks', 'public');
        }

        $task->update([
            'status' => 'submitted',
            'submission_note' => $validated['submission_note'] ?? null,
            'submission_file' => $validated['submission_file'] ?? $task->submission_file,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]);

        return redirect()->route('staff.tasks.show', $task)->with('success', 'تم تسليم المهمة، بانتظار مراجعة المدير.');
    }

    public function startWork(StaffTask $task)
    {
        $this->abortUnlessOwner($task);

        if ($task->status === 'pending') {
            $task->update(['status' => 'in_progress']);
        }

        return redirect()->route('staff.tasks.show', $task);
    }

    private function abortUnlessOwner(StaffTask $task): void
    {
        $member = Auth::guard('staff')->user();
        abort_unless((int) $task->assigned_to === (int) $member->id, 403);
    }
}
