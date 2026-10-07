@extends('layouts.staff')

@section('title', $task->title)
@section('breadcrumb', __('تفاصيل المهمة'))

@section('content')
@if($task->student_id && (int)$task->assigned_to === (int)auth('staff')->id() && $task->status !== 'approved')
<a href="{{ route('staff.tasks.student.show', $task) }}" class="block p-4 text-orange-500 font-bold">{{ __('بيانات الطالب للمهمة') }} #{{ $task->student_id }}</a>
@endif
@auth('web')
@if(auth('web')->user()->isSuperAdmin())
<form action="{{ route('admin.tasks.student.grant', $task) }}" method="POST" class="p-6 border rounded-2xl bg-white space-y-3">
    @csrf
    <label>{{ __('رقم الطالب المرتبط بالمهمة') }}<input type="number" min="1" name="student_id" value="{{ $task->student_id }}" class="border rounded-xl p-3"></label>
    <label><input type="checkbox" name="can_edit_student" @checked($task->can_edit_student)> {{ __('تعديل بيانات الطالب') }}</label>
    <label><input type="checkbox" name="can_upload_student_documents" @checked($task->can_upload_student_documents)> {{ __('إضافة مستندات الطالب') }}</label>
    <button class="bg-orange-500 text-white p-3 rounded-xl">{{ __('حفظ صلاحيات المهمة') }}</button>
</form>
@endif
@endauth

<div class="max-w-3xl mx-auto space-y-6" x-data="{ preview: null }">
    @php
        $member = auth()->guard('staff')->user();
        $previewableExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf'];
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    @endphp

    <a href="{{ $member->canViewPerformance() ? route('staff.manage.index') : route('staff.tasks.index') }}" class="flex items-center gap-2 text-slate-500 hover:text-gold-600 font-bold transition text-sm w-fit">
        <span>{{ $member->canViewPerformance() ? 'العودة لإدارة المهام' : 'العودة لمهامي' }}</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
    </a>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl p-4 text-sm font-bold">{{ __(session('success')) }}</div>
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
                    <span class="text-[10px] font-black text-slate-400 uppercase">{{ __('أولوية') }} {{ $pr[1] }}</span>
                    @if($task->is_late)
                        <span class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-rose-100 text-rose-600">{{ __('متأخرة ⏰') }}</span>
                    @endif
                </div>
                <h1 class="text-xl font-black text-slate-900">{{ $task->title }}</h1>
            </div>
            <span class="text-[10px] font-black px-3 py-1.5 rounded-xl shrink-0 {{ $st[0] }}">{{ $st[1] }}</span>
        </div>

        @if($task->description)
            <p class="text-sm text-slate-600 font-bold leading-relaxed whitespace-pre-wrap">{{ $task->description }}</p>
        @endif

        @if($task->attachment_path)
            @php $attExt = strtolower(pathinfo($task->attachment_path, PATHINFO_EXTENSION)); @endphp
            <div class="flex items-center gap-2 w-fit">
                <div class="flex items-center gap-3 bg-gold-50 border border-gold-100 rounded-2xl px-4 py-3">
                    <svg class="w-5 h-5 text-gold-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span class="text-xs font-black text-gold-700">{{ __('الملف المرفق مع المهمة') }}</span>
                    @if(in_array($attExt, $previewableExts))
                        <button type="button" @click="preview = { url: '{{ $task->attachment_url }}', type: '{{ in_array($attExt, $imageExts) ? 'image' : 'pdf' }}' }" class="text-[11px] font-black text-navy-700 bg-navy-50 hover:bg-navy-100 px-3 py-1.5 rounded-lg transition">{{ __('👁️ معاينة') }}</button>
                    @endif
                    <a href="{{ $task->attachment_url }}" download target="_blank" class="text-[11px] font-black text-slate-500 hover:text-slate-700 px-2 py-1.5 transition">{{ __('⬇️ تحميل') }}</a>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-4 text-xs font-bold text-slate-500 border-t border-slate-100 pt-6">
            <p>{{ __('عيّنها:') }} {{ $task->assigner->name ?? '—' }}</p>
            <p>{{ __('الموعد النهائي:') }} {{ $task->deadline_at->format('Y-m-d H:i') }}</p>
            @if(!$isOwner)
                <p class="col-span-2">{{ __('الموظف المسؤول:') }} {{ $task->assignee->name ?? '—' }}</p>
            @endif
        </div>

        @if($task->rejection_reason)
            <div class="bg-rose-50 border border-rose-100 rounded-2xl p-4">
                <p class="text-rose-600 font-black text-xs mb-1">{{ __('ملاحظات المدير على التسليم السابق:') }}</p>
                <p class="text-rose-700 text-sm font-bold whitespace-pre-wrap">{{ $task->rejection_reason }}</p>
            </div>
        @endif

        @if($isOwner && $task->status === 'pending')
            <form action="{{ route('staff.tasks.start', $task) }}" method="POST">
                @csrf
                <button type="submit" class="bg-navy-900 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-navy-800 transition">{{ __('بدء العمل على المهمة') }}</button>
            </form>
        @endif

        @if($isOwner && $task->status === 'in_progress' && $task->submission_file)
            @php $previousSubmissionUrl = \Storage::disk('public')->url($task->submission_file); @endphp
            <div class="bg-orange-50 border border-orange-100 rounded-2xl p-4 flex flex-wrap items-center gap-3">
                <span class="text-xs font-black text-orange-700">{{ __('ملف التسليم السابق محفوظ بعد الإرجاع') }}</span>
                <a href="{{ $previousSubmissionUrl }}" target="_blank" download class="text-xs font-black underline">{{ __('تحميل الملف') }}</a>
                <form action="{{ route('staff.tasks.submission-file.delete', $task) }}" method="POST" onsubmit="return confirm('حذف ملف التسليم السابق؟')">@csrf @method('DELETE')<button class="text-xs font-black text-rose-600">{{ __('حذف ورفع بديل') }}</button></form>
            </div>
        @endif
        @if($isOwner && in_array($task->status, ['pending', 'in_progress']))
            <form action="{{ route('staff.tasks.submit', $task) }}" method="POST" enctype="multipart/form-data" class="space-y-4 border-t border-slate-100 pt-6" x-data="{ waiting: false, seconds: 5, timer: null, queue(event) { if (this.waiting) return; this.waiting = true; this.seconds = 5; this.timer = setInterval(() => { this.seconds--; if (this.seconds <= 0) { clearInterval(this.timer); event.target.submit(); } }, 1000); }, cancel() { clearInterval(this.timer); this.waiting = false; this.seconds = 5; } }" @submit.prevent="queue($event)">
                @csrf
                <h3 class="font-black text-slate-800">{{ __('تسليم المهمة') }}</h3>
                <div>
                    <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('ملاحظة (اختياري)') }}</label>
                    <textarea name="submission_note" rows="3" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500"></textarea>
                </div>
                <div>
                    <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('مرفق (اختياري)') }}</label>
                    <input type="file" name="submission_file" class="w-full bg-slate-50 border-0 rounded-2xl p-3 text-slate-700 font-bold text-xs">
                </div>
                <div>
                    <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('رابط خارجي (اختياري)') }}</label>
                    <input type="url" name="submission_link" placeholder="https://..." dir="ltr" class="w-full bg-slate-50 border-0 rounded-2xl p-3 text-slate-700 font-bold text-xs">
                    <p class="text-[10px] text-slate-400 mt-1">{{ __('يُفضّل رفع الملف مباشرة على الموقع بدل رابط خارجي، حتى يُحسب وقت شغلك عالموقع.') }}</p>
                </div>
                <div x-show="waiting" x-cloak class="flex items-center justify-between gap-3 bg-orange-50 border border-orange-200 rounded-2xl p-3"><span class="text-xs font-black text-orange-700">{{ __('سيتم الإرسال خلال') }} <span x-text="seconds"></span> {{ __('ثوانٍ') }}</span><button type="button" @click="cancel()" class="px-4 py-2 bg-white border border-orange-200 text-orange-700 rounded-xl text-xs font-black">{{ __('إلغاء الإرسال') }}</button></div>
                <button x-show="!waiting" type="submit" class="w-full bg-gold-600 hover:bg-gold-700 text-white py-3.5 rounded-2xl font-black text-sm transition">{{ __('تسليم المهمة للمراجعة') }}</button>
            </form>
        @endif

        @if($task->status === 'submitted')
            <div class="bg-amber-50 border border-amber-100 rounded-2xl p-4 text-amber-700 font-bold text-sm space-y-2">
                <p>{{ __('تم تسليم المهمة، بانتظار المراجعة.') }}</p>
                @if($task->submission_note)
                    <p class="text-xs">{{ __('الملاحظة:') }} {{ $task->submission_note }}</p>
                @endif
                @if($task->submission_file)
                    @php
                        $subExt = strtolower(pathinfo($task->submission_file, PATHINFO_EXTENSION));
                        $subUrl = \Storage::disk('public')->url($task->submission_file);
                    @endphp
                    <div class="flex items-center gap-3">
                        @if(in_array($subExt, $previewableExts))
                            <button type="button" @click="preview = { url: '{{ $subUrl }}', type: '{{ in_array($subExt, $imageExts) ? 'image' : 'pdf' }}' }" class="text-xs underline">{{ __('👁️ معاينة الملف المُسلَّم') }}</button>
                        @endif
                        <a href="{{ $subUrl }}" download target="_blank" class="text-xs underline">{{ __('⬇️ تحميل') }}</a>
                    </div>
                @endif
                @if($task->submission_link)
                    <a href="{{ $task->submission_link }}" target="_blank" class="block text-xs underline">🔗 {{ $task->submission_link }}</a>
                @endif
            </div>

            @if($member->isManager())
                <div class="border-t border-slate-100 pt-6 space-y-4">
                    <h3 class="font-black text-slate-800">{{ __('مراجعة التسليم') }}</h3>
                    <div class="flex flex-col sm:flex-row gap-3" x-data="{ rejecting: false }">
                        <form action="{{ route('staff.manage.approve', $task) }}" method="POST" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-2xl font-black text-sm transition">{{ __('اعتماد المهمة') }}</button>
                        </form>
                        <button type="button" @click="rejecting = !rejecting" class="flex-1 bg-rose-50 hover:bg-rose-100 text-rose-600 py-3 rounded-2xl font-black text-sm transition">{{ __('رفض وإرجاع للموظف') }}</button>
                        <div x-show="rejecting" x-cloak class="w-full">
                            <form action="{{ route('staff.manage.reject', $task) }}" method="POST" class="flex gap-2">
                                @csrf
                                <textarea name="rejection_reason" rows="3" required placeholder="{{ __('سبب الرفض / ملاحظات') }}" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold">
                                </textarea>
                                <button type="submit" class="bg-rose-600 text-white px-5 py-3 rounded-2xl font-black text-sm hover:bg-rose-700 transition">{{ __('تأكيد') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endif

        @if($task->status === 'approved')
            <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-4 text-emerald-700 font-black text-sm">
                {{ __('✅ تم اعتماد هذه المهمة، عمل ممتاز!') }}
            </div>
        @endif
    </div>

    {{-- خيط النقاش تحت المهمة --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8 space-y-5">
        <h3 class="font-black text-slate-800">{{ __('💬 نقاش المهمة') }}</h3>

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
                <p class="text-xs text-slate-300 font-bold text-center py-4">{{ __('لا توجد تعليقات بعد') }}</p>
            @endforelse
        </div>

        <form action="{{ route('staff.tasks.comments.store', $task) }}" method="POST" class="flex items-center gap-3 border-t border-slate-100 pt-5">
            @csrf
            <input type="text" name="message_text" required placeholder="{{ __('اكتب استفسار أو ملاحظة...') }}" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-gold-500">
            <button type="submit" class="bg-gold-600 hover:bg-gold-700 text-white px-6 py-3 rounded-2xl font-black text-sm transition shrink-0">{{ __('إرسال') }}</button>
        </form>
    </div>

    {{-- نافذة معاينة الملف --}}
    <div x-show="preview" x-cloak x-transition.opacity @click.self="preview = null" @keydown.escape.window="preview = null" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-[1.5rem] shadow-2xl max-w-4xl w-full max-h-[85vh] flex flex-col overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 shrink-0">
                <p class="text-xs font-black text-slate-600">{{ __('معاينة الملف') }}</p>
                <button type="button" @click="preview = null" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
            </div>
            <div class="flex-1 overflow-auto p-4 flex items-center justify-center bg-slate-50">
                <template x-if="preview && preview.type === 'image'">
                    <img :src="preview.url" class="max-w-full max-h-[70vh] object-contain rounded-xl">
                </template>
                <template x-if="preview && preview.type === 'pdf'">
                    <iframe :src="preview.url" class="w-full h-[70vh] rounded-xl border-0"></iframe>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
