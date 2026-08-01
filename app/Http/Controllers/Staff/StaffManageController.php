<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use App\Models\StaffTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffManageController extends Controller
{
    public function index(Request $request)
    {
        $query = StaffTask::with(['assignee', 'assigner'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('assignee')) {
            $query->where('assigned_to', $request->assignee);
        }

        $tasks = $query->paginate(15)->withQueryString();
        $members = StaffMember::where('status', 'active')->orderBy('name')->get();

        $stats = [
            'pending' => StaffTask::where('status', 'pending')->count(),
            'in_progress' => StaffTask::where('status', 'in_progress')->count(),
            'submitted' => StaffTask::where('status', 'submitted')->count(),
            'late' => StaffTask::where('status', '!=', 'approved')->where('deadline_at', '<', now())->count(),
        ];

        return view('staff.manage.index', compact('tasks', 'members', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'assigned_to' => 'required|exists:staff_members,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'deadline_hours' => 'nullable|integer|min:1|max:720',
        ]);

        $hours = (int) ($validated['deadline_hours'] ?? 48);

        StaffTask::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'assigned_to' => $validated['assigned_to'],
            'assigned_by' => Auth::guard('staff')->id(),
            'priority' => $validated['priority'],
            'status' => 'pending',
            'deadline_at' => now()->addHours($hours),
        ]);

        return redirect()->route('staff.manage.index')->with('success', 'تم تعيين المهمة بنجاح');
    }

    public function approve(StaffTask $task)
    {
        abort_unless($task->status === 'submitted', 422, 'المهمة لسا ما تسلّمت.');

        $task->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return redirect()->back()->with('success', 'تم اعتماد المهمة.');
    }

    public function reject(Request $request, StaffTask $task)
    {
        abort_unless($task->status === 'submitted', 422, 'المهمة لسا ما تسلّمت.');

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $task->update([
            'status' => 'in_progress',
            'rejection_reason' => $validated['rejection_reason'],
            'submitted_at' => null,
        ]);

        return redirect()->back()->with('success', 'تم إرجاع المهمة للموظف مع الملاحظات.');
    }

    public function destroy(StaffTask $task)
    {
        $task->delete();

        return redirect()->route('staff.manage.index')->with('success', 'تم حذف المهمة.');
    }
}
