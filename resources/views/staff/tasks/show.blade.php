@extends('layouts.staff')

@section('title', $task->title)
@section('breadcrumb', 'تفاصيل المهمة')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <a href="{{ route('staff.tasks.index') }}" class="flex items-center gap-2 text-slate-500 hover:text-gold-600 font-bold transition text-sm w-fit">
        <span>العودة لمهامي</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
    </a>

    @php
        $statusMap = [
            'pending' => ['bg-slate-100 text-slate-600', 'لم يبدأ'],
            'in_progress' => ['bg-blue-100 text-blue-700', 'قيد التنفيذ'],
            'submitted' => ['bg-amber-100 text-amber-700', 'بانتظار المراجعة'],
            'approved' => ['bg-emerald-100 text-emerald-700', 'مُعتمدة'],
        ];
        $priorityMap = [
            'low' => ['bg-slate-300', 'منخفضة'],
            'medium' => ['bg-blue-400', 'متوسطة'],
            'high' => ['bg-amber-500', 'عالية'],
            'urgent' => ['bg-rose-500', 'عاجلة'],
        ];
        $st = $statusMap[$task->status] ?? $statusMap['pending'];
        $pr = $priorityMap[$task->priority] ?? $priorityMap['medium'];
    @endphp

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8 space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="w-2.5 h-2.5 rounded-full {{ $pr[0] }}"></span>
                    <span class="text-[10px] font-black text-slate-400 uppercase">أولوية {{ $pr[1] }}</span>
                    @if($task->is_late)
                        <span class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-rose-100 text-rose-600">متأخرة ⏰</span>
                    @endif
                </div>
                <h1 class="text-xl font-black text-slate-900">{{ $task->title }}</h1>
            </div>
            <span class="text-[10px] font-black px-3 py-1.5 rounded-xl shrink-0 {{ $st[0] }}">{{ $st[1] }}</span>
        </div>

        @if($task->description)
            <p class="text-sm text-slate-600 font-bold leading-relaxed">{{ $task->description }}</p>
        @endif

        <div class="grid grid-cols-2 gap-4 text-xs font-bold text-slate-500 border-t border-slate-100 pt-6">
            <p>عيّنها: {{ $task->assigner->name ?? '—' }}</p>
            <p>الموعد النهائي: {{ $task->deadline_at->format('Y-m-d H:i') }}</p>
        </div>

        @if($task->status === 'rejected' || $task->rejection_reason)
            <div class="bg-rose-50 border border-rose-100 rounded-2xl p-4">
                <p class="text-rose-600 font-black text-xs mb-1">ملاحظات المدير على التسليم السابق:</p>
                <p class="text-rose-700 text-sm font-bold">{{ $task->rejection_reason }}</p>
            </div>
        @endif

        @if($task->status === 'pending')
            <form action="{{ route('staff.tasks.start', $task) }}" method="POST">
                @csrf
                <button type="submit" class="bg-navy-900 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-navy-800 transition">بدء العمل على المهمة</button>
            </form>
        @endif

        @if(in_array($task->status, ['pending', 'in_progress']))
            <form action="{{ route('staff.tasks.submit', $task) }}" method="POST" enctype="multipart/form-data" class="space-y-4 border-t border-slate-100 pt-6">
                @csrf
                <h3 class="font-black text-slate-800">تسليم المهمة</h3>
                <div>
                    <label class="block text-slate-500 font-bold mb-2 text-xs">ملاحظة (اختياري)</label>
                    <textarea name="submission_note" rows="3" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500"></textarea>
                </div>
                <div>
                    <label class="block text-slate-500 font-bold mb-2 text-xs">مرفق (اختياري)</label>
                    <input type="file" name="submission_file" class="w-full bg-slate-50 border-0 rounded-2xl p-3 text-slate-700 font-bold text-xs">
                </div>
                <button type="submit" class="w-full bg-gold-600 hover:bg-gold-700 text-white py-3.5 rounded-2xl font-black text-sm transition">تسليم المهمة للمراجعة</button>
            </form>
        @endif

        @if($task->status === 'submitted')
            <div class="bg-amber-50 border border-amber-100 rounded-2xl p-4 text-amber-700 font-bold text-sm">
                تم تسليم المهمة، بانتظار مراجعة المدير.
                @if($task->submission_note)
                    <p class="mt-2 text-xs">ملاحظتك: {{ $task->submission_note }}</p>
                @endif
                @if($task->submission_file)
                    <a href="{{ \Storage::disk('public')->url($task->submission_file) }}" target="_blank" class="block mt-2 text-xs underline">عرض المرفق ↗</a>
                @endif
            </div>
        @endif

        @if($task->status === 'approved')
            <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-4 text-emerald-700 font-black text-sm">
                ✅ تم اعتماد هذه المهمة، عمل ممتاز!
            </div>
        @endif
    </div>
</div>
@endsection
