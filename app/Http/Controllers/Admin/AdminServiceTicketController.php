<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceTicket;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminServiceTicketController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $tickets = ServiceTicket::with(['claimant:id,name', 'creator:id,name'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $staffMembers = StaffMember::where('status', 'active')->orderBy('name')->get();

        $counts = [
            'pending' => ServiceTicket::where('status', 'pending')->count(),
            'claimed' => ServiceTicket::where('status', 'claimed')->count(),
            'submitted' => ServiceTicket::where('status', 'submitted')->count(),
            'completed' => ServiceTicket::where('status', 'completed')->count(),
        ];

        return view('admin.service-tickets', compact('tickets', 'staffMembers', 'status', 'counts'));
    }

    public function show(ServiceTicket $ticket)
    {
        $ticket->load(['claimant:id,name', 'creator:id,name']);
        return view('admin.service-tickets.show', compact('ticket'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'student_site_id' => 'required|string|max:50',
            'service_price' => 'nullable|integer|min:0|max:1000000',
            'student_data_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,webp,zip|max:8192',
            'extra_link' => 'nullable|url|max:500',
            'admin_notes' => 'nullable|string|max:5000',
            'deadline_at' => 'nullable|date',
            'assign_to' => 'nullable|exists:staff_members,id',
        ]);

        $studentDataPath = null;
        if ($request->hasFile('student_data_file')) {
            $studentDataPath = $request->file('student_data_file')->store('service-tickets/student-data', 'public');
        }

        $status = 'pending';
        $claimedBy = null;
        if (!empty($validated['assign_to'])) {
            $alreadyBusy = ServiceTicket::where('claimed_by', $validated['assign_to'])
                ->whereIn('status', ['claimed', 'submitted'])
                ->exists();
            if ($alreadyBusy) {
                return back()->with('error', __('هذا الموظف يشتغل على تذكرة ثانية حالياً، لازم يسلّمها أو تُلغى قبل ما تعيّن له تذكرة جديدة.'))->withInput();
            }
            $status = 'claimed';
            $claimedBy = $validated['assign_to'];
        }

        ServiceTicket::create([
            'title' => $validated['title'],
            'student_site_id' => $validated['student_site_id'],
            'service_price' => $validated['service_price'] ?? null,
            'student_data_path' => $studentDataPath,
            'extra_link' => $validated['extra_link'] ?? null,
            'admin_notes' => $validated['admin_notes'] ?? null,
            'deadline_at' => $validated['deadline_at'] ?? null,
            'status' => $status,
            'claimed_by' => $claimedBy,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', __('تم إنشاء التذكرة بنجاح'));
    }

    public function assign(Request $request, ServiceTicket $ticket)
    {
        $validated = $request->validate([
            'assign_to' => 'nullable|exists:staff_members,id',
        ]);

        if (empty($validated['assign_to'])) {
            $ticket->update(['claimed_by' => null, 'status' => 'pending']);
            return back()->with('success', __('تم إرجاع التذكرة لمجموعة الطلبات المتاحة'));
        }

        $alreadyBusy = ServiceTicket::where('id', '!=', $ticket->id)
            ->where('claimed_by', $validated['assign_to'])
            ->whereIn('status', ['claimed', 'submitted'])
            ->exists();
        if ($alreadyBusy) {
            return back()->with('error', __('هذا الموظف يشتغل على تذكرة ثانية حالياً.'));
        }

        $ticket->update(['claimed_by' => $validated['assign_to'], 'status' => 'claimed']);

        return back()->with('success', __('تم تعيين التذكرة بنجاح'));
    }

    public function approve(ServiceTicket $ticket)
    {
        // كانت abort_unless(...) هون بترجع صفحة خطأ 422 عامة بدل رسالة واضحة -
        // لو حدا ضغط الزر وقت التذكرة تغيّرت حالتها بالفعل (مثلاً موظف تاني
        // اعتمدها قبله بلحظات)، كان يبدو للأدمن إنه الزر "ما بيشتغل بالمرة".
        if ($ticket->status !== 'submitted') {
            return back()->with('error', __('هذه التذكرة لم تعد بحالة "مراجعة" - ربما تم التعامل معها بالفعل من قبل شخص آخر.'));
        }

        if ($ticket->canUndoSubmission()) {
            return back()->with('error', __('انتظر انتهاء مهلة تراجع الموظف (5 ثوانٍ) ثم راجع التسليم.'));
        }

        $ticket->update(['status' => 'completed', 'undo_until' => null]);

        if ($ticket->service_price && $ticket->claimant) {
            $ticket->claimant->increment('balance', $ticket->service_price);
        }

        return back()->with('success', __('تم اعتماد التذكرة كمكتملة'));
    }

    public function reject(Request $request, ServiceTicket $ticket)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:5000',
            'deadline_at' => 'nullable|date',
        ]);

        if ($ticket->status !== 'submitted') {
            return back()->with('error', __('هذه التذكرة لم تعد بحالة "مراجعة" - ربما تم التعامل معها بالفعل من قبل شخص آخر.'));
        }


        if ($ticket->canUndoSubmission()) {
            return back()->with('error', __('انتظر انتهاء مهلة تراجع الموظف (5 ثوانٍ) قبل إرجاع التذكرة.'));
        }

        $ticket->update([
            'status' => 'claimed',
            'rejection_reason' => $validated['rejection_reason'],
            'deadline_at' => $validated['deadline_at'] ?? $ticket->deadline_at,
            'undo_until' => null,
        ]);

        return back()->with('success', __('تم إرجاع التذكرة للموظف لإعادة العمل عليها'));
    }

    public function update(Request $request, ServiceTicket $ticket)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'student_site_id' => 'required|string|max:50',
            'service_price' => 'nullable|integer|min:0|max:1000000',
            'extra_link' => 'nullable|url|max:500',
            'admin_notes' => 'nullable|string|max:5000',
            'deadline_at' => 'nullable|date',
        ]);

        $ticket->update($validated);

        return back()->with('success', __('تم تحديث بيانات التذكرة بنجاح'));
    }

    /**
     * الحذف حقيقي (مش soft-delete)، بس رقم التذكرة (reference) قائم على
     * auto-increment id المتصاعد دايماً بقاعدة البيانات - مش بيرجع يتكرر
     * لتذكرة تانية حتى لو انحذفت هاي. بنسجّل Log قبل الحذف حتى يضل في أثر
     * لمين حذف شو ومتى، تبع طلب المتابعة.
     */
    public function destroy(ServiceTicket $ticket)
    {
        Log::warning('Service ticket deleted', [
            'ticket_id' => $ticket->id,
            'reference' => $ticket->reference,
            'student_site_id' => $ticket->student_site_id,
            'status' => $ticket->status,
            'deleted_by' => Auth::id(),
            'deleted_by_name' => Auth::user()?->name,
        ]);

        if ($ticket->student_data_path) {
            Storage::disk('public')->delete($ticket->student_data_path);
        }
        if ($ticket->deliverable_paths) {
            foreach ($ticket->deliverable_paths as $path) {
                Storage::disk('public')->delete($path);
            }
        }

        $ticket->delete();

        return back()->with('success', __('تم حذف التذكرة نهائياً'));
    }

    /**
     * تفريغ ملفات التذاكر المكتملة (بيانات الطالب + التسليمات) - يبقي سجل
     * التذكرة نفسه للتاريخ، نفس نمط StaffManageController::purgeAllFiles.
     */
    public function purgeAllFiles()
    {
        $deleted = 0;

        ServiceTicket::where('status', 'completed')
            ->where(function ($q) {
                $q->whereNotNull('student_data_path')->orWhereNotNull('deliverable_paths');
            })
            ->each(function (ServiceTicket $ticket) use (&$deleted) {
                if ($ticket->student_data_path) {
                    Storage::disk('public')->delete($ticket->student_data_path);
                    $ticket->student_data_path = null;
                    $deleted++;
                }
                if ($ticket->deliverable_paths) {
                    foreach ($ticket->deliverable_paths as $path) {
                        Storage::disk('public')->delete($path);
                        $deleted++;
                    }
                    $ticket->deliverable_paths = null;
                }
                $ticket->save();
            });

        return back()->with('success', "تم تفريغ {$deleted} ملف من التذاكر المكتملة نهائياً.");
    }
}
