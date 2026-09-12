@extends('layouts.staff')

@section('title', $ticket->title ?: 'تذكرة خدمات')
@section('breadcrumb', 'تذاكر الخدمات / ' . $ticket->reference)

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{
    remaining: {{ $ticket->canUndoSubmission() ? max(1, now()->diffInSeconds($ticket->undo_until, false)) : 0 }},
    init() { if (this.remaining > 0) { const timer = setInterval(() => { this.remaining--; if (this.remaining <= 0) { clearInterval(timer); window.location.reload(); } }, 1000); } }
}">
    <div>
        <a href="{{ route('staff.tickets.index') }}" class="text-xs font-black text-orange-600">← العودة إلى التذاكر</a>
        <h1 class="text-2xl font-black text-slate-900 mt-2">{{ $ticket->title ?: 'تذكرة خدمة ' . $ticket->reference }}</h1>
        <p class="text-xs font-bold text-slate-400 mt-1">{{ $ticket->reference }} · الطالب #{{ $ticket->student_site_id }} · {{ $ticket->service_price ? number_format($ticket->service_price) . ' شيكل' : 'بدون سعر' }}</p>
    </div>

    @if(session('success'))<div class="p-4 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl text-sm font-bold">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="p-4 bg-rose-50 border border-rose-100 text-rose-700 rounded-2xl text-sm font-bold">{{ session('error') }}</div>@endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 bg-white rounded-[2rem] border border-slate-100 shadow-sm p-7 space-y-7">
            <div>
                <h2 class="text-xs font-black text-slate-400 mb-3">تعليمات وملاحظات الإدارة</h2>
                <p class="text-sm font-bold text-slate-700 whitespace-pre-wrap leading-8">{{ $ticket->admin_notes ?: 'لا توجد ملاحظات.' }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @if($ticket->student_data_path)<a href="{{ Storage::disk('public')->url($ticket->student_data_path) }}" target="_blank" download class="px-4 py-3 bg-slate-100 text-slate-700 rounded-xl text-xs font-black">تنزيل بيانات الطالب</a>@endif
                @if($ticket->extra_link)<a href="{{ $ticket->extra_link }}" target="_blank" class="px-4 py-3 bg-slate-100 text-slate-700 rounded-xl text-xs font-black">فتح الرابط الإضافي</a>@endif
            </div>

            @if($ticket->rejection_reason)
            <div class="bg-rose-50 border border-rose-100 rounded-2xl p-5">
                <h2 class="text-xs font-black text-rose-700 mb-2">سبب إرجاع الإدارة للتذكرة</h2>
                <p class="text-sm font-bold text-rose-900 whitespace-pre-wrap leading-8">{{ $ticket->rejection_reason }}</p>
            </div>
            @endif

            @if($ticket->status === 'claimed' && $ticket->claimed_by === $member->id)
            <form action="{{ route('staff.tickets.submit', $ticket) }}" method="POST" enctype="multipart/form-data" class="border-t border-slate-100 pt-6 space-y-4">
                @csrf
                <div><label class="block text-xs font-black text-slate-500 mb-2">ملاحظة التسليم (اختياري)</label><textarea name="submission_note" rows="4" class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-sm font-bold"></textarea></div>
                <div><label class="block text-xs font-black text-slate-500 mb-2">ملفات التسليم (اختيارية)</label><input type="file" name="deliverables[]" multiple class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 text-xs font-bold"><p class="text-[10px] text-slate-400 mt-2">يمكنك تسليم التذكرة بملاحظة فقط إذا كانت الخدمة لا تحتاج ملفاً.</p></div>
                <button class="w-full bg-emerald-600 text-white py-3.5 rounded-xl text-sm font-black">تسليم للمراجعة</button>
            </form>
            @endif

            @if($ticket->canUndoSubmission() && $ticket->claimed_by === $member->id)
            <div class="bg-amber-50 border border-amber-100 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-sm font-black text-amber-800">تم الإرسال. يمكنك التراجع خلال <span x-text="remaining"></span> ثوانٍ.</p>
                <form action="{{ route('staff.tickets.submit.undo', $ticket) }}" method="POST">@csrf<button class="bg-amber-600 text-white px-5 py-2.5 rounded-xl text-xs font-black">تراجع عن التسليم</button></form>
            </div>
            @endif

            @if($ticket->submission_note)<div class="bg-orange-50 border border-orange-100 rounded-2xl p-5"><h2 class="text-xs font-black text-orange-700 mb-2">ملاحظة التسليم</h2><p class="text-sm font-bold text-orange-900 whitespace-pre-wrap leading-8">{{ $ticket->submission_note }}</p></div>@endif
            @if($ticket->deliverable_paths)
            <div>
                <h2 class="text-xs font-black text-slate-400 mb-3">ملفات التسليم الحالية</h2>
                <div class="flex flex-wrap gap-3">
                    @foreach($ticket->deliverable_paths as $index => $path)
                    <div class="inline-flex items-center bg-emerald-50 rounded-xl overflow-hidden">
                        <a href="{{ Storage::disk('public')->url($path) }}" target="_blank" download class="px-4 py-3 text-emerald-700 text-xs font-black">تنزيل ملف {{ $index + 1 }}</a>
                        @if($ticket->status === 'claimed' && $ticket->claimed_by === $member->id)
                        <form action="{{ route('staff.tickets.deliverables.delete', [$ticket, $index]) }}" method="POST" onsubmit="return confirm('حذف هذا الملف لرفع بديل؟')">@csrf @method('DELETE')<button class="px-3 py-3 bg-rose-50 text-rose-600 text-xs font-black">حذف</button></form>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </section>

        <aside class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-6 space-y-5 h-fit">
            <div><span class="text-[10px] font-black text-slate-400 block">الحالة</span><span class="text-sm font-black text-slate-800">{{ $ticket->status }}</span></div>
            <div><span class="text-[10px] font-black text-slate-400 block">الموعد النهائي</span><span class="text-sm font-black {{ $ticket->deadline_at?->isPast() ? 'text-rose-600' : 'text-slate-800' }}">{{ $ticket->deadline_at?->format('Y-m-d H:i') ?: 'غير محدد' }}</span></div>
            @if($ticket->status === 'pending' && $member->canClaimTickets())<form action="{{ route('staff.tickets.claim', $ticket) }}" method="POST">@csrf<button class="w-full bg-orange-600 text-white py-3 rounded-xl text-xs font-black">أخذ التذكرة</button></form>@endif
            @if($ticket->status === 'claimed' && $ticket->claimed_by === $member->id)<form action="{{ route('staff.tickets.release', $ticket) }}" method="POST">@csrf<button class="w-full bg-slate-100 text-slate-600 py-3 rounded-xl text-xs font-black">إرجاع التذكرة</button></form>@endif
        </aside>
    </div>
</div>
@endsection
