<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffNotification;
use App\Models\StaffTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffTaskController extends Controller
{
    public function index(Request $request)
    {
        $member = Auth::guard('staff')->user();
        $archive = $request->boolean('archive');

        $query = StaffTask::forAssignee($member->id)->with('assigner');

        if ($archive) {
            $query->where('status', 'approved');
        } else {
            $query->where('status', '!=', 'approved');
        }

        $tasks = $archive
            ? $query->latest('approved_at')->get()
            : $query->orderBy('employee_sort_order')->orderBy('deadline_at')->get();

        return view('staff.tasks.index', compact('tasks', 'archive'));
    }

    public function show(StaffTask $task)
    {
        $this->abortUnlessCanView($task);

        $task->load(['comments.sender', 'assignee', 'assigner']);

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
            'submission_link' => 'nullable|url|max:1000',
        ]);

        if ($request->hasFile('submission_file')) {
            $validated['submission_file'] = $request->file('submission_file')->store('staff_tasks', 'public');
        }

        $task->update([
            'status' => 'submitted',
            'submission_note' => $validated['submission_note'] ?? null,
            'submission_file' => $validated['submission_file'] ?? $task->submission_file,
            'submission_link' => $validated['submission_link'] ?? null,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]);

        StaffNotification::notify(
            $task->assigned_by,
            'task_submitted',
            'تم تسليم مهمة للمراجعة',
            $task->title,
            $task->id
        );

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

    public function addComment(Request $request, StaffTask $task)
    {
        $this->abortUnlessCanView($task);

        $validated = $request->validate([
            'message_text' => 'required|string|max:2000',
        ]);

        $member = Auth::guard('staff')->user();

        $comment = $task->comments()->create([
            'sender_id' => $member->id,
            'message_text' => $validated['message_text'],
        ]);

        // نبّه الطرف التاني (لو الموظف علّق نبّه المدير، ولو المدير علّق نبّه الموظف)
        $recipientId = $member->id === $task->assigned_to ? $task->assigned_by : $task->assigned_to;
        if ($recipientId && $recipientId !== $member->id) {
            StaffNotification::notify(
                $recipientId,
                'task_comment',
                'تعليق جديد على مهمة: ' . $task->title,
                $validated['message_text'],
                $task->id
            );
        }

        return redirect()->route('staff.tasks.show', $task)->with('success', 'تم إضافة التعليق');
    }

    public function reorder(Request $request)
    {
        $member = Auth::guard('staff')->user();

        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer',
        ]);

        foreach ($validated['order'] as $index => $taskId) {
            StaffTask::where('id', $taskId)->where('assigned_to', $member->id)->update(['employee_sort_order' => $index]);
        }

        return response()->json(['success' => true]);
    }

    private function abortUnlessOwner(StaffTask $task): void
    {
        $member = Auth::guard('staff')->user();
        abort_unless((int) $task->assigned_to === (int) $member->id, 403);
    }

    /**
     * صاحب المهمة أو أي مدير يقدر يشوف تفاصيلها ويعلّق - عشان صفحة تفاصيل
     * واحدة مشتركة بين الموظف والمدير بدل صفحتين منفصلتين.
     */
    private function abortUnlessCanView(StaffTask $task): void
    {
        $member = Auth::guard('staff')->user();
        abort_unless(
            (int) $task->assigned_to === (int) $member->id || $member->isManager(),
            403
        );
    }
}
