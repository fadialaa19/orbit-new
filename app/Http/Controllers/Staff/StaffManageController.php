<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ArchiveCategory;
use App\Models\ArchiveDocument;
use App\Models\StaffMember;
use App\Models\StaffNotification;
use App\Models\StaffTask;
use App\Notifications\StaffTaskAssigned;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffManageController extends Controller
{
    public function index(Request $request)
    {
        $query = StaffTask::with(['assignee', 'assigner'])->latest();

        if ($request->status === 'late') {
            $query->where('status', '!=', 'approved')->where('deadline_at', '<', now());
        } elseif ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('assignee')) {
            $query->where('assigned_to', $request->assignee);
        }

        $tasks = $query->paginate(15)->withQueryString();
        $members = StaffMember::where('status', 'active')
            ->withCount(['assignedTasks as active_tasks_count' => function ($q) {
                $q->where('status', '!=', 'approved');
            }])
            ->orderBy('name')->get();
        $categories = ArchiveCategory::orderBy('name')->get();
        $member = Auth::guard('staff')->user();

        $stats = [
            'pending' => StaffTask::where('status', 'pending')->count(),
            'in_progress' => StaffTask::where('status', 'in_progress')->count(),
            'submitted' => StaffTask::where('status', 'submitted')->count(),
            'late' => StaffTask::where('status', '!=', 'approved')->where('deadline_at', '<', now())->count(),
        ];

        return view('staff.manage.index', compact('tasks', 'members', 'stats', 'categories', 'member'));
    }

    /**
     * تفريغ ملفات المهام (المرفق الأصلي + التسليم) - يستهدف المهام المعتمدة
     * فقط، حتى ما نمسح مرفقات مهام لسا شغالة عليها؛ يبقي سجل المهمة نفسه
     * (العنوان، من سلّم، متى) للتاريخ، بس بيشيل الملف الفعلي من التخزين.
     */
    public function purgeAllFiles()
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->isManager(), 403);

        $deleted = 0;

        StaffTask::where('status', 'approved')
            ->where(function ($q) {
                $q->whereNotNull('attachment_path')->orWhereNotNull('submission_file')->orWhereNotNull('submission_link');
            })
            ->each(function (StaffTask $task) use (&$deleted) {
                if ($task->attachment_path) {
                    \Storage::disk('public')->delete($task->attachment_path);
                    $task->attachment_path = null;
                    $deleted++;
                }
                if ($task->submission_file) {
                    \Storage::disk('public')->delete($task->submission_file);
                    $task->submission_file = null;
                    $deleted++;
                }
                if ($task->submission_link) {
                    $task->submission_link = null;
                    $deleted++;
                }
                $task->save();
            });

        return redirect()->back()->with('success', "تم تفريغ {$deleted} ملف من المهام المعتمدة نهائياً.");
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip',
            'assigned_to' => 'required|exists:staff_members,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'deadline_hours' => 'nullable|integer|min:1|max:720',
            'category_id' => 'nullable|exists:archive_categories,id',
            'service_price' => 'nullable|numeric|min:0|max:99999999.99',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('staff_task_attachments', 'public');
        }

        $hours = (int) ($validated['deadline_hours'] ?? 48);

        $task = StaffTask::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'attachment_path' => $attachmentPath,
            'assigned_to' => $validated['assigned_to'],
            'assigned_by' => Auth::guard('staff')->id(),
            'priority' => $validated['priority'],
            'status' => 'pending',
            'deadline_at' => now()->addHours($hours),
            'category_id' => $validated['category_id'] ?? null,
            'service_price' => $validated['service_price'] ?? null,
        ]);

        StaffNotification::notify(
            $task->assigned_to,
            'task_assigned',
            'مهمة جديدة: ' . $task->title,
            'الموعد النهائي: ' . $task->deadline_at->format('Y-m-d H:i'),
            $task->id,
            route('staff.tasks.show', $task)
        );

        try {
            $task->assignee->notify(new StaffTaskAssigned($task));
        } catch (\Throwable $e) {
            \Log::warning('Task assignment email failed: ' . $e->getMessage());
        }

        return redirect()->route('staff.manage.index')->with('success', __('تم تعيين المهمة بنجاح'));
    }

    public function update(Request $request, StaffTask $task)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip',
            'assigned_to' => 'required|exists:staff_members,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'deadline_at' => 'required|date',
            'category_id' => 'nullable|exists:archive_categories,id',
            'service_price' => 'nullable|numeric|min:0|max:99999999.99',
        ]);

        if ($request->hasFile('attachment')) {
            if ($task->attachment_path) {
                \Storage::disk('public')->delete($task->attachment_path);
            }
            $validated['attachment_path'] = $request->file('attachment')->store('staff_task_attachments', 'public');
        }
        unset($validated['attachment']);

        $reassigned = (int) $validated['assigned_to'] !== $task->assigned_to;

        $task->update($validated);

        if ($reassigned) {
            StaffNotification::notify(
                $task->assigned_to,
                'task_assigned',
                'مهمة جديدة: ' . $task->title,
                'الموعد النهائي: ' . $task->deadline_at->format('Y-m-d H:i'),
                $task->id
            );

            try {
                $task->assignee->notify(new StaffTaskAssigned($task));
            } catch (\Throwable $e) {
                \Log::warning('Task reassignment email failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('staff.manage.index')->with('success', __('تم تعديل المهمة.'));
    }

    public function remind(StaffTask $task)
    {
        abort_if($task->status === 'approved', 422, 'المهمة معتمدة بالفعل.');
        try {
            $task->assignee->notify(new \App\Notifications\StaffTaskReminder($task));
        } catch (\Throwable $e) {
            \Log::warning('Task reminder email failed: ' . $e->getMessage());
            return back()->with('error', __('تعذر إرسال التذكير بالبريد حالياً.'));
        }
        return back()->with('success', __('تم إرسال تذكير المهمة للموظف بالبريد.'));
    }

    public function approve(StaffTask $task)    {
        abort_unless($task->status === 'submitted', 422, 'المهمة لسا ما تسلّمت.');

        $task->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        // إذا حُدّد سعر خدمة للمهمة (موظفين خارجيين يشتغلوا بالقطعة)، يُضاف
        // المبلغ لرصيد الموظف المسؤول تلقائياً لحظة الاعتماد فقط - ما بيصير
        // مرتين لأن اعتماد المهمة انتقال حالة يحصل مرة وحدة (submitted -> approved).
        if ($task->service_price) {
            $task->assignee->increment('balance', $task->service_price);
        }

        // أرشفة تلقائية: إذا حدّد المدير تصنيفاً للمهمة عند إنشائها، وسلّم
        // الموظف ملفاً أو رابطاً، ينزل التسليم بالأرشيف تلقائياً بدون أي
        // خطوة يدوية إضافية - راجع StaffArchiveController للرفع المباشر
        // (بدون ربط بمهمة) والتعديل اليدوي بعد الأرشفة.
        if ($task->category_id && ($task->submission_file || $task->submission_link)) {
            ArchiveDocument::create([
                'title' => $task->title,
                'category_id' => $task->category_id,
                'staff_member_id' => $task->assigned_to,
                'archived_by' => Auth::guard('staff')->id(),
                'file_path' => $task->submission_file,
                'external_link' => $task->submission_link,
                'worked_at' => ($task->submitted_at ?? now())->toDateString(),
                'source_task_id' => $task->id,
            ]);
        }

        StaffNotification::notify(
            $task->assigned_to,
            'task_approved',
            'تم اعتماد مهمتك: ' . $task->title,
            null,
            $task->id,
            route('staff.tasks.show', $task)
        );

        return redirect()->back()->with('success', __('تم اعتماد المهمة.'));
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

        StaffNotification::notify(
            $task->assigned_to,
            'task_rejected',
            'تم إرجاع مهمة لتحتاج تعديل: ' . $task->title,
            $validated['rejection_reason'],
            $task->id,
            route('staff.tasks.show', $task)
        );

        return redirect()->back()->with('success', __('تم إرجاع المهمة للموظف مع الملاحظات.'));
    }

    public function destroy(StaffTask $task)
    {
        $task->delete();

        return redirect()->route('staff.manage.index')->with('success', __('تم حذف المهمة.'));
    }
}
