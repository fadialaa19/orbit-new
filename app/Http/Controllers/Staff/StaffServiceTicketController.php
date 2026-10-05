<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ServiceTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StaffServiceTicketController extends Controller
{
    public function index()
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canViewTickets(), 403);

        $tickets = ServiceTicket::with('claimant:id,name')->latest()->get();
        $columns = [
            'pending' => $tickets->where('status', 'pending'),
            'claimed' => $tickets->where('status', 'claimed'),
            'submitted' => $tickets->where('status', 'submitted'),
            'completed' => $tickets->where('status', 'completed'),
        ];

        // تذكرته الحالية (لو في وحدة) - تحدد إذا يقدر يطالب بتذكرة جديدة
        $myActiveTicket = ServiceTicket::where('claimed_by', $member->id)
            ->whereIn('status', ['claimed', 'submitted'])
            ->first();

        return view('staff.tickets.index', compact('columns', 'member', 'myActiveTicket'));
    }

    /**
     * المطالبة بتذكرة من "قيد الانتظار" - محصورة بموظف واحد نشط في كل مرة
     * حتى يضطر يسلّم أو يفرّغ (release) قبل ما ياخد وحدة جديدة، عشان يحفّزه
     * على السرعة زي ما طلب صاحب المشروع بالضبط.
     */
    public function show(ServiceTicket $ticket)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canViewTickets(), 403);
        $ticket->load('claimant:id,name');
        return view('staff.tickets.show', compact('ticket', 'member'));
    }

    public function claim(ServiceTicket $ticket)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($member->canClaimTickets(), 403);

        if ($ticket->status !== 'pending') {
            return back()->with('error', __('هذه التذكرة تم أخذها من موظف آخر بالفعل.'));
        }

        $alreadyBusy = ServiceTicket::where('claimed_by', $member->id)->whereIn('status', ['claimed', 'submitted'])->exists();
        if ($alreadyBusy) {
            return back()->with('error', __('عندك تذكرة شغالة عليها حالياً - سلّمها أو فرّغها الأول قبل ما تاخد وحدة جديدة.'));
        }

        $ticket->update(['status' => 'claimed', 'claimed_by' => $member->id]);

        return back()->with('success', __('تم أخذ التذكرة! ابدأ الشغل عليها.'));
    }

    /**
     * إرجاع تذكرة مأخوذة للمجموعة العامة بدون تسليم - لو الموظف ما قدر
     * يكملها، حتى يقدر ياخد غيرها ولا تظل التذكرة عالقة عنده للأبد.
     */
    public function release(ServiceTicket $ticket)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($ticket->claimed_by === $member->id && $ticket->status === 'claimed', 403);

        $ticket->update(['status' => 'pending', 'claimed_by' => null]);

        return back()->with('success', __('تم إرجاع التذكرة لمجموعة الطلبات المتاحة.'));
    }

    public function submit(Request $request, ServiceTicket $ticket)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($ticket->claimed_by === $member->id && $ticket->status === 'claimed', 403);

        $validated = $request->validate([
            'deliverables' => 'nullable|array',
            'deliverables.*' => 'file|mimes:pdf,doc,docx,jpg,jpeg,png,webp,zip|max:8192',
            'submission_note' => 'nullable|string|max:5000',
        ]);

        $paths = $ticket->deliverable_paths ?? [];
        foreach ($request->file('deliverables', []) as $file) {
            $paths[] = $file->store('service-tickets/deliverables', 'public');
        }

        $ticket->update([
            'status' => 'submitted',
            'deliverable_paths' => $paths ?: null,
            'submission_note' => $validated['submission_note'] ?? null,
            'rejection_reason' => null,
            'submitted_at' => now(),
            'undo_until' => now()->addSeconds(5),
        ]);

        return back()->with('success', __('تم إرسال التذكرة للمراجعة. يمكنك التراجع خلال 5 ثوانٍ.'));
    }

    public function undoSubmission(ServiceTicket $ticket)
    {
        $member = Auth::guard('staff')->user();
        abort_unless((int) $ticket->claimed_by === (int) $member->id, 403);

        if (!$ticket->canUndoSubmission()) {
            return back()->with('error', __('انتهت مهلة التراجع عن التسليم.'));
        }

        $ticket->update([
            'status' => 'claimed',
            'submitted_at' => null,
            'undo_until' => null,
        ]);

        return back()->with('success', __('تم التراجع عن التسليم ويمكنك تعديل الملفات أو الملاحظة.'));
    }

    public function deleteDeliverable(ServiceTicket $ticket, int $index)
    {
        $member = Auth::guard('staff')->user();
        abort_unless((int) $ticket->claimed_by === (int) $member->id, 403);
        abort_if($ticket->status === 'completed', 422, 'لا يمكن حذف ملف من تذكرة مكتملة.');

        $paths = array_values($ticket->deliverable_paths ?? []);
        abort_unless(array_key_exists($index, $paths), 404);

        Storage::disk('public')->delete($paths[$index]);
        array_splice($paths, $index, 1);
        $ticket->update(['deliverable_paths' => $paths ?: null]);

        return back()->with('success', __('تم حذف ملف التسليم، ويمكنك رفع ملف بديل.'));
    }
}
