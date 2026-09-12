<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ServiceTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            return back()->with('error', 'هذه التذكرة تم أخذها من موظف آخر بالفعل.');
        }

        $alreadyBusy = ServiceTicket::where('claimed_by', $member->id)->whereIn('status', ['claimed', 'submitted'])->exists();
        if ($alreadyBusy) {
            return back()->with('error', 'عندك تذكرة شغالة عليها حالياً - سلّمها أو فرّغها الأول قبل ما تاخد وحدة جديدة.');
        }

        $ticket->update(['status' => 'claimed', 'claimed_by' => $member->id]);

        return back()->with('success', 'تم أخذ التذكرة! ابدأ الشغل عليها.');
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

        return back()->with('success', 'تم إرجاع التذكرة لمجموعة الطلبات المتاحة.');
    }

    public function submit(Request $request, ServiceTicket $ticket)
    {
        $member = Auth::guard('staff')->user();
        abort_unless($ticket->claimed_by === $member->id && $ticket->status === 'claimed', 403);

        $validated = $request->validate([
            'deliverables' => 'required|array|min:1',
            'deliverables.*' => 'file|mimes:pdf,doc,docx,jpg,jpeg,png,webp,zip|max:8192',
            'submission_note' => 'nullable|string|max:5000',
        ]);

        $paths = $ticket->deliverable_paths ?? [];
        foreach ($request->file('deliverables', []) as $file) {
            $paths[] = $file->store('service-tickets/deliverables', 'public');
        }

        $ticket->update(['status' => 'submitted', 'deliverable_paths' => $paths, 'submission_note' => $validated['submission_note'] ?? null]);

        return back()->with('success', 'تم تسليم التذكرة! بتنتظر اعتماد الإدارة.');
    }
}
