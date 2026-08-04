@extends('layouts.staff')

@section('title', $task->title)
@section('breadcrumb', 'تفاصيل المهمة')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    @php $member = auth()->guard('staff')->user(); @endphp

    <a href="{{ $member->isManager() ? route('staff.manage.index') : route('staff.tasks.index') }}" class="flex items-center gap-2 text-slate-500 hover:text-gold-600 font-bold transition text-sm w-fit">
        <span>{{ $member->isManager() ? 'العودة لإدارة المهام' : 'العودة لمهامي' }}</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
    </a>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl p-4 text-sm font-bold">{{ session('success') }}</div>
    @endif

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
        $isOwner = (int) $task->assigned_to === (int) $member->id;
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

        @if($task->attachment_path)
            <a href="{{ $task->attachment_url }}" target="_blank" class="flex items-center gap-3 bg-gold-50 border border-gold-100 rounded-2xl px-4 py-3 w-fit hover:bg-gold-100 transition">
                <svg class="w-5 h-5 text-gold-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span class="text-xs font-black text-gold-700">تحميل الملف المرفق مع المهمة</span>
            </a>
        @endif

        <div class="grid grid-cols-2 gap-4 text-xs font-bold text-slate-500 border-t border-slate-100 pt-6">
            <p>عيّنها: {{ $task->assigner->name ?? '—' }}</p>
            <p>الموعد النهائي: {{ $task->deadline_at->format('Y-m-d H:i') }}</p>
            @if(!$isOwner)
                <p class="col-span-2">الموظف المسؤول: {{ $task->assignee->name ?? '—' }}</p>
            @endif
        </div>

        @if($task->rejection_reason)
            <div class="bg-rose-50 border border-rose-100 rounded-2xl p-4">
                <p class="text-rose-600 font-black text-xs mb-1">ملاحظات المدير على التسليم السابق:</p>
                <p class="text-rose-700 text-sm font-bold">{{ $task->rejection_reason }}</p>
            </div>
        @endif

        @if($isOwner && $task->status === 'pending')
            <form action="{{ route('staff.tasks.start', $task) }}" method="POST">
                @csrf
                <button type="submit" class="bg-navy-900 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-navy-800 transition">بدء العمل على المهمة</button>
            </form>
        @endif

        @if($isOwner && in_array($task->status, ['pending', 'in_progress']))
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
                <div>
                    <label class="block text-slate-500 font-bold mb-2 text-xs">رابط خارجي (اختياري)</label>
                    <input type="url" name="submission_link" placeholder="https://..." dir="ltr" class="w-full bg-slate-50 border-0 rounded-2xl p-3 text-slate-700 font-bold text-xs">
                    <p class="text-[10px] text-slate-400 mt-1">يُفضّل رفع الملف مباشرة على الموقع بدل رابط خارجي، حتى يُحسب وقت شغلك عالموقع.</p>
                </div>
                <button type="submit" class="w-full bg-gold-600 hover:bg-gold-700 text-white py-3.5 rounded-2xl font-black text-sm transition">تسليم المهمة للمراجعة</button>
            </form>
        @endif

        @if($task->status === 'submitted')
            <div class="bg-amber-50 border border-amber-100 rounded-2xl p-4 text-amber-700 font-bold text-sm space-y-2">
                <p>تم تسليم المهمة، بانتظار المراجعة.</p>
                @if($task->submission_note)
                    <p class="text-xs">الملاحظة: {{ $task->submission_note }}</p>
                @endif
                @if($task->submission_file)
                    <a href="{{ \Storage::disk('public')->url($task->submission_file) }}" target="_blank" class="block text-xs underline">📎 عرض المرفق ↗</a>
                @endif
                @if($task->submission_link)
                    <a href="{{ $task->submission_link }}" target="_blank" class="block text-xs underline">🔗 {{ $task->submission_link }}</a>
                @endif
            </div>

            @if($member->isManager())
                <div class="border-t border-slate-100 pt-6 space-y-4">
                    <h3 class="font-black text-slate-800">مراجعة التسليم</h3>
                    <div class="flex flex-col sm:flex-row gap-3" x-data="{ rejecting: false }">
                        <form action="{{ route('staff.manage.approve', $task) }}" method="POST" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-2xl font-black text-sm transition">اعتماد المهمة</button>
                        </form>
                        <button type="button" @click="rejecting = !rejecting" class="flex-1 bg-rose-50 hover:bg-rose-100 text-rose-600 py-3 rounded-2xl font-black text-sm transition">رفض وإرجاع للموظف</button>
                        <div x-show="rejecting" x-cloak class="w-full">
                            <form action="{{ route('staff.manage.reject', $task) }}" method="POST" class="flex gap-2">
                                @csrf
                                <input type="text" name="rejection_reason" required placeholder="سبب الرفض / ملاحظات" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold">
                                <button type="submit" class="bg-rose-600 text-white px-5 py-3 rounded-2xl font-black text-sm hover:bg-rose-700 transition">تأكيد</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endif

        @if($task->status === 'approved')
            <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-4 text-emerald-700 font-black text-sm">
                ✅ تم اعتماد هذه المهمة، عمل ممتاز!
            </div>
        @endif
    </div>

    {{-- خيط النقاش تحت المهمة --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8 space-y-5">
        <h3 class="font-black text-slate-800">💬 نقاش المهمة</h3>

        <div class="space-y-4">
            @forelse($task->comments as $comment)
                <div class="flex gap-3 {{ $comment->sender_id === $member->id ? 'flex-row-reverse text-left' : '' }}">
                    <div class="w-8 h-8 rounded-xl bg-gold-100 text-gold-700 flex items-center justify-center text-xs font-black shrink-0">
                        {{ mb_substr($comment->sender->name ?? '؟', 0, 1) }}
                    </div>
                    <div class="max-w-[80%]">
                        <p class="text-[10px] font-black text-slate-400 mb-1">{{ $comment->sender->name ?? 'موظف' }} · {{ $comment->created_at->diffForHumans() }}</p>
                        <div class="rounded-2xl px-4 py-2.5 text-sm font-bold {{ $comment->sender_id === $member->id ? 'bg-navy-900 text-white' : 'bg-slate-100 text-slate-700' }}">
                            <p class="whitespace-pre-wrap">{{ $comment->message_text }}</p>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-300 font-bold text-center py-4">لا توجد تعليقات بعد</p>
            @endforelse
        </div>

        <form action="{{ route('staff.tasks.comments.store', $task) }}" method="POST" class="flex items-center gap-3 border-t border-slate-100 pt-5">
            @csrf
            <input type="text" name="message_text" required placeholder="اكتب استفسار أو ملاحظة..." class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-gold-500">
            <button type="submit" class="bg-gold-600 hover:bg-gold-700 text-white px-6 py-3 rounded-2xl font-black text-sm transition shrink-0">إرسال</button>
        </form>
    </div>
</div>
@endsection
