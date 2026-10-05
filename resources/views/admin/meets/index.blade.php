@extends('layouts.admin')

@section('title', __('اللقاءات الإرشادية'))
@section('breadcrumb', __('اللقاءات الإرشادية'))

@section('content')
<div x-data="{
    addOpen: false,
    editOpen: false,
    reminderOpen: false,
    reminderMeet: { id: null, title: '' },
    studentSearch: '',
    editing: { id: null, title: '', description: '', meet_link: '', scheduled_at: '', xp_reward: 50, status: 'scheduled' },
    openEdit(meet) {
        this.editing = { ...meet };
        this.editOpen = true;
    },
    openReminder(meet) {
        this.reminderMeet = meet;
        this.studentSearch = '';
        this.reminderOpen = true;
    }
}" class="max-w-full mx-auto space-y-8">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ __(session('success')) }}
        </div>
    @endif
    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-rose-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ __(session('error')) }}
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-slate-900">{{ __('اللقاءات الإرشادية') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('لقاءات مباشرة يشارك فيها طلاب سافروا تجربتهم مع طلاب المنصة - حجز مقاعد وتتبع حضور') }}</p>
        </div>
        <button type="button" @click="addOpen = true" class="bg-gold-600 text-white px-5 py-2.5 rounded-xl font-black text-xs hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all shrink-0">
            {{ __('+ لقاء جديد') }}
        </button>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr class="border-b border-slate-100">
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('اللقاء') }}</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الموعد') }}</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الحجوزات') }}</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الحالة') }}</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($meets as $meet)
                    @php
                        $statusMap = [
                            'scheduled' => ['قادم', 'sky'],
                            'completed' => ['انتهى', 'emerald'],
                            'cancelled' => ['ملغى', 'rose'],
                        ];
                        [$sLabel, $sColor] = $statusMap[$meet->status] ?? [$meet->status, 'slate'];
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="p-5">
                            <p class="font-black text-sm text-slate-800">{{ $meet->title }}</p>
                            <p class="text-[11px] text-slate-400 font-bold mt-0.5">⚡ {{ $meet->xp_reward }} {{ __('XP للحضور الكامل') }}</p>
                        </td>
                        <td class="p-5 text-xs font-bold text-slate-500">{{ $meet->scheduled_at->translatedFormat('j F Y - h:i A') }}</td>
                        <td class="p-5">
                            <a href="{{ route('admin.meets.reservations', $meet) }}" class="text-xs font-black text-gold-600 hover:underline">
                                {{ $meet->reservations_count }} {{ __('حجز') }}
                            </a>
                            <p class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $meet->attended_full_count }} {{ __('حضروا للنهاية') }}</p>
                        </td>
                        <td class="p-5">
                            <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-{{ $sColor }}-50 text-{{ $sColor }}-600 border border-{{ $sColor }}-100">{{ $sLabel }}</span>
                        </td>
                        <td class="p-5">
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('admin.meets.reservations', $meet) }}" class="px-3 py-2 bg-navy-900 text-white rounded-xl text-xs font-black hover:bg-navy-800 transition">{{ __('الحضور') }}</a>
                                @if($meet->status === 'scheduled')
                                <button type="button" @click="openReminder({ id: {{ $meet->id }}, title: @js($meet->title) })" class="px-3 py-2 bg-gold-50 text-gold-700 rounded-xl text-xs font-black hover:bg-gold-100 transition" title="{{ __('إرسال تذكير') }}">{{ __('تذكير') }}</button>
                                @endif
                                <button type="button" @click="openEdit({{ Illuminate\Support\Js::from([
                                    'id' => $meet->id, 'title' => $meet->title, 'description' => $meet->description,
                                    'meet_link' => $meet->meet_link, 'scheduled_at' => $meet->scheduled_at->format('Y-m-d\TH:i'),
                                    'xp_reward' => $meet->xp_reward, 'status' => $meet->status,
                                ]) }})" class="p-2 bg-slate-50 text-slate-500 rounded-xl hover:bg-slate-100 transition" title="{{ __('تعديل') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <form action="{{ route('admin.meets.destroy', $meet) }}" method="POST" onsubmit="return confirm('حذف لقاء «{{ $meet->title }}» نهائياً؟ رح تنحذف معه كل الحجوزات.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 bg-rose-50 text-rose-500 rounded-xl hover:bg-rose-100 transition" title="{{ __('حذف') }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="p-10 text-center text-slate-400 font-bold text-sm">{{ __('لا توجد لقاءات مضافة بعد') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-50">{{ $meets->links() }}</div>
    </div>

    {{-- مودال إرسال التذكير بالبريد --}}
    <div x-show="reminderOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="reminderOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none overflow-y-auto">
            <div x-show="reminderOpen" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto pointer-events-auto my-8">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-black text-lg text-slate-900">{{ __('إرسال تذكير بالبريد') }}</h3>
                        <p class="text-xs text-slate-400 font-bold mt-1" x-text="reminderMeet.title"></p>
                    </div>
                    <button @click="reminderOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form :action="'{{ url('/admin/meets') }}/' + reminderMeet.id + '/send-reminder'" method="POST" class="p-6 space-y-5">
                    @csrf
                    <div class="space-y-3">
                        <label class="flex items-center gap-3 p-4 rounded-2xl border-2 border-slate-100 cursor-pointer hover:border-gold-300">
                            <input type="radio" name="audience" value="all" checked class="text-gold-600 focus:ring-gold-500">
                            <span><strong class="block text-sm font-black text-slate-800">{{ __('كل الطلاب') }}</strong><small class="text-xs text-slate-400 font-bold">{{ __('إرسال إلى جميع الطلاب الذين لديهم بريد إلكتروني') }}</small></span>
                        </label>
                        <label class="flex items-center gap-3 p-4 rounded-2xl border-2 border-slate-100 cursor-pointer hover:border-gold-300">
                            <input type="radio" name="audience" value="selected" class="text-gold-600 focus:ring-gold-500">
                            <span><strong class="block text-sm font-black text-slate-800">{{ __('طلاب محددون') }}</strong><small class="text-xs text-slate-400 font-bold">{{ __('اختر طالبًا أو أكثر من القائمة') }}</small></span>
                        </label>
                    </div>
                    <div class="border border-slate-100 rounded-2xl p-4">
                        <input type="search" x-model="studentSearch" placeholder="{{ __('ابحث بالاسم أو البريد الإلكتروني') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition" dir="auto">
                        <div class="mt-3 max-h-56 overflow-y-auto divide-y divide-slate-50">
                            @foreach($students as $student)
                            <label x-show="!studentSearch || @js(mb_strtolower($student->name . ' ' . $student->email)) .includes(studentSearch.toLowerCase())" class="flex items-center gap-3 py-3 cursor-pointer">
                                <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="text-gold-600 rounded focus:ring-gold-500">
                                <span class="min-w-0"><strong class="block text-sm font-bold text-slate-700 truncate">{{ $student->name }}</strong><small class="block text-xs text-slate-400 truncate" dir="ltr">{{ $student->email }}</small></span>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    <button type="submit" onclick="return confirm('سيتم إرسال الرسالة بالبريد حسب الاختيار المحدد. هل تريد المتابعة؟')" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('إرسال الرسالة') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال لقاء جديد --}}
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="addOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none overflow-y-auto">
            <div x-show="addOpen" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto pointer-events-auto my-8">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">{{ __('لقاء جديد') }}</h3>
                    <button @click="addOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form action="{{ route('admin.meets.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('عنوان اللقاء *') }}</label>
                        <input type="text" name="title" required placeholder="{{ __('لقاء مع طلاب درسوا في إيطاليا') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الوصف (اختياري)') }}</label>
                        <textarea name="description" rows="3" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('صورة الغلاف (اختياري)') }}</label>
                        <input type="file" name="cover_image" accept="image/*" class="w-full text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رابط الانضمام (Zoom / Google Meet) *') }}</label>
                        <input type="url" name="meet_link" required placeholder="https://zoom.us/j/..." dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        <p class="text-[10px] text-slate-400 mt-1.5">{{ __('ما بيظهر إلا للطالب اللي حجز مقعد.') }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الموعد *') }}</label>
                            <input type="datetime-local" name="scheduled_at" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('نقاط XP للحضور الكامل') }}</label>
                            <input type="number" name="xp_reward" value="50" min="0" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('إنشاء اللقاء') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال تعديل لقاء --}}
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="editOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none overflow-y-auto">
            <div x-show="editOpen" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto pointer-events-auto my-8">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">{{ __('تعديل اللقاء') }}</h3>
                    <button @click="editOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form :action="'{{ url('/admin/meets') }}/' + editing.id" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('عنوان اللقاء *') }}</label>
                        <input type="text" name="title" x-model="editing.title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الوصف') }}</label>
                        <textarea name="description" x-model="editing.description" rows="3" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('صورة الغلاف (اترك فاضي للإبقاء على الحالية)') }}</label>
                        <input type="file" name="cover_image" accept="image/*" class="w-full text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رابط الانضمام *') }}</label>
                        <input type="url" name="meet_link" x-model="editing.meet_link" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الموعد *') }}</label>
                            <input type="datetime-local" name="scheduled_at" x-model="editing.scheduled_at" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('نقاط XP') }}</label>
                            <input type="number" name="xp_reward" x-model="editing.xp_reward" min="0" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الحالة') }}</label>
                        <select name="status" x-model="editing.status" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="scheduled">{{ __('قادم') }}</option>
                            <option value="completed">{{ __('انتهى') }}</option>
                            <option value="cancelled">{{ __('ملغى') }}</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('حفظ التعديلات') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
