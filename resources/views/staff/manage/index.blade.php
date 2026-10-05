@extends('layouts.staff')

@section('title', __('إدارة المهام'))
@section('breadcrumb', __('إدارة المهام'))

@section('content')
<div class="max-w-full mx-auto space-y-6" x-data="{
    assignModal: false,
    rejectModal: false,
    rejectTaskId: null,
    editModal: false,
    editTask: {},
    openEdit(task) {
        this.editTask = { ...task };
        this.editModal = true;
    },
}">
    <style>[x-cloak] { display: none !important; }</style>

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <h1 class="text-xl font-black text-slate-800">{{ __('إدارة المهام') }}</h1>
        @if($member->isManager())
        <div class="flex items-center gap-2">
            <form action="{{ route('staff.manage.purge-files') }}" method="POST" onsubmit="return confirm('هيك رح تُحذف نهائياً كل ملفات ومرفقات المهام المعتمدة (المرفقات + التسليمات + الروابط)، مع بقاء سجل المهام نفسه. متأكد؟');">
                @csrf
                <button type="submit" class="bg-rose-50 text-rose-600 px-5 py-3 rounded-2xl font-black text-sm hover:bg-rose-100 transition shadow-sm">{{ __('🧹 تفريغ الملفات') }}</button>
            </form>
            <button @click="assignModal = true" class="bg-gold-600 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-gold-700 transition shadow-lg shadow-gold-100 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                {{ __('تعيين مهمة جديدة') }}
            </button>
        </div>
        @endif
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="{{ route('staff.manage.index', ['status' => 'pending']) }}" class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden hover:shadow-md transition">
            <div class="absolute top-0 right-0 w-1 h-full bg-slate-300"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-1">{{ __('لم تبدأ') }}</p>
            <span class="text-2xl font-black text-slate-800">{{ $stats['pending'] }}</span>
        </a>
        <a href="{{ route('staff.manage.index', ['status' => 'in_progress']) }}" class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden hover:shadow-md transition">
            <div class="absolute top-0 right-0 w-1 h-full bg-blue-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-1">{{ __('قيد التنفيذ') }}</p>
            <span class="text-2xl font-black text-slate-800">{{ $stats['in_progress'] }}</span>
        </a>
        <a href="{{ route('staff.manage.index', ['status' => 'submitted']) }}" class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden hover:shadow-md transition">
            <div class="absolute top-0 right-0 w-1 h-full bg-amber-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-1">{{ __('بانتظار المراجعة') }}</p>
            <span class="text-2xl font-black text-slate-800">{{ $stats['submitted'] }}</span>
        </a>
        <a href="{{ route('staff.manage.index', ['status' => 'late']) }}" class="bg-rose-50 p-5 rounded-[1.5rem] border border-rose-100 shadow-sm relative overflow-hidden hover:shadow-md transition">
            <div class="absolute top-0 right-0 w-1 h-full bg-rose-500"></div>
            <p class="text-[10px] font-black text-rose-400 uppercase mb-1">{{ __('متأخرة') }}</p>
            <span class="text-2xl font-black text-rose-600">{{ $stats['late'] }}</span>
        </a>
    </div>

    {{-- فلاتر --}}
    <form method="GET" class="bg-white rounded-[1.5rem] border border-slate-100 shadow-sm p-4 flex flex-wrap items-center gap-3">
        <select name="status" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">{{ __('كل الحالات') }}</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('لم تبدأ') }}</option>
            <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>{{ __('قيد التنفيذ') }}</option>
            <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>{{ __('بانتظار المراجعة') }}</option>
            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>{{ __('مُعتمدة') }}</option>
            <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>{{ __('متأخرة') }}</option>
        </select>
        <select name="assignee" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">{{ __('كل الموظفين') }}</option>
            @foreach($members as $m)
                <option value="{{ $m->id }}" {{ request('assignee') == $m->id ? 'selected' : '' }}>{{ $m->name }} ({{ $m->active_tasks_count }} {{ __('مهمة نشطة)') }}</option>
            @endforeach
        </select>
        <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white rounded-xl px-5 py-2.5 text-xs font-black transition-all">{{ __('تصفية') }}</button>
        @if(request()->hasAny(['status', 'assignee']))
            <a href="{{ route('staff.manage.index') }}" class="text-[11px] font-bold text-slate-400 hover:text-slate-600">{{ __('إلغاء التصفية') }}</a>
        @endif
    </form>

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
    @endphp

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('المهمة') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الموظف') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الأولوية') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الحالة') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الموعد النهائي') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase text-left">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($tasks as $task)
                    @php
                        $st = $statusMap[$task->status] ?? $statusMap['pending'];
                        $pr = $priorityMap[$task->priority] ?? $priorityMap['medium'];
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-5">
                            <p class="text-xs font-black text-slate-800">{{ $task->title }}</p>
                        </td>
                        <td class="px-6 py-5">
                            <p class="text-xs font-bold text-slate-600">{{ $task->assignee->name ?? '—' }}</p>
                        </td>
                        <td class="px-6 py-5">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full {{ $pr[0] }}"></span>
                                <span class="text-[10px] font-bold text-slate-500">{{ $pr[1] }}</span>
                            </span>
                        </td>
                        <td class="px-6 py-5">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg {{ $st[0] }}">{{ $st[1] }}</span>
                            @if($task->is_late)
                                <span class="text-[10px] font-black px-2 py-1 rounded-lg bg-rose-100 text-rose-600">{{ __('متأخرة') }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <p class="text-[11px] font-bold text-slate-500">{{ $task->deadline_at->format('Y-m-d H:i') }}</p>
                        </td>
                        <td class="px-6 py-5 text-left">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('staff.tasks.show', $task) }}" class="px-4 py-1.5 bg-slate-100 text-slate-600 rounded-lg text-[10px] font-black hover:bg-slate-200 shadow-sm transition-all">{{ __('عرض') }}</a>
                                @if($member->isManager())
                                <button @click="openEdit(@js([
                                    'id' => $task->id,
                                    'title' => $task->title,
                                    'description' => $task->description,
                                    'assigned_to' => $task->assigned_to,
                                    'priority' => $task->priority,
                                    'deadline_at' => $task->deadline_at->format('Y-m-d\TH:i'),
                                    'category_id' => $task->category_id,
                                    'service_price' => $task->service_price,
                                ]))" class="px-4 py-1.5 bg-slate-100 text-slate-600 rounded-lg text-[10px] font-black hover:bg-slate-200 shadow-sm transition-all">{{ __('تعديل') }}</button>
                                @if($task->status === 'submitted')
                                    <form action="{{ route('staff.manage.approve', $task) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-4 py-1.5 bg-emerald-600 text-white rounded-lg text-[10px] font-black hover:bg-emerald-700 shadow-sm transition-all">{{ __('اعتماد') }}</button>
                                    </form>
                                    <button @click="rejectModal = true; rejectTaskId = {{ $task->id }}" class="px-4 py-1.5 bg-rose-500 text-white rounded-lg text-[10px] font-black hover:bg-rose-600 shadow-sm transition-all">{{ __('رفض') }}</button>
                                @endif
                                @if($task->status !== 'approved')<form action="{{ route('staff.manage.remind', $task) }}" method="POST" class="inline">@csrf<button type="submit" class="px-3 py-1.5 bg-orange-50 text-orange-600 rounded-lg text-[10px] font-black" title="{{ __('إرسال تذكير بالبريد') }}">{{ __('🔔 تذكير') }}</button></form>@endif
                                <form action="{{ route('staff.manage.destroy', $task) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذه المهمة نهائياً؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-all">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-10 text-center text-slate-400 font-bold">{{ __('لا توجد مهام بعد') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tasks->hasPages())
            <div class="p-6 border-t border-slate-50">{{ $tasks->links() }}</div>
        @endif
    </div>

    {{-- مودال تعيين مهمة جديدة --}}
    <div x-show="assignModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="assignModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="assignModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">{{ __('تعيين مهمة جديدة') }}</h3>
                    <button @click="assignModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form action="{{ route('staff.manage.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('عنوان المهمة') }}</label>
                        <input type="text" name="title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الوصف (اختياري)') }}</label>
                        <textarea name="description" rows="3" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ملف مرفق (اختياري)') }}</label>
                        <input type="file" name="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black file:text-xs">
                        <p class="text-[10px] text-slate-400 mt-1">{{ __('PDF, Word, Excel, PowerPoint، صور، أو ملف مضغوط - حتى 10 ميجابايت') }}</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('تعيين إلى') }}</label>
                        <select name="assigned_to" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('اختر موظف') }}</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->name }} ({{ $m->job_title ?: $m->staff_role }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الأولوية') }}</label>
                            <select name="priority" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="low">{{ __('منخفضة') }}</option>
                                <option value="medium" selected>{{ __('متوسطة') }}</option>
                                <option value="high">{{ __('عالية') }}</option>
                                <option value="urgent">{{ __('عاجلة') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('المهلة (ساعات)') }}</label>
                            <input type="number" name="deadline_hours" value="48" min="1" max="720" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('تصنيف الأرشيف (اختياري)') }}</label>
                        <select name="category_id" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('بدون تصنيف') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1.5">{{ __('لو حدّدت تصنيفاً، تسليم الموظف يُؤرشف تلقائياً بهذا القسم عند اعتماد المهمة.') }}</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('سعر الخدمة بالشيكل (اختياري)') }}</label>
                        <input type="number" name="service_price" step="0.01" min="0" placeholder="{{ __('اتركه فارغاً لموظفي الأقسام') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        <p class="text-[10px] text-slate-400 mt-1.5">{{ __('خاص بالموظفين الخارجيين اللي بشتغلوا بالقطعة - المبلغ يُضاف لرصيدهم تلقائياً عند اعتماد المهمة.') }}</p>
                    </div>
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('تعيين المهمة') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال تعديل مهمة --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="editModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">{{ __('تعديل المهمة') }}</h3>
                    <button @click="editModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form :action="'/staff/manage/' + editTask.id" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('عنوان المهمة') }}</label>
                        <input type="text" name="title" x-model="editTask.title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الوصف (اختياري)') }}</label>
                        <textarea name="description" x-model="editTask.description" rows="3" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('استبدال الملف المرفق (اختياري)') }}</label>
                        <input type="file" name="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black file:text-xs">
                        <p class="text-[10px] text-slate-400 mt-1">{{ __('اتركه فارغاً للإبقاء على الملف الحالي (إن وُجد)') }}</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('تعيين إلى') }}</label>
                        <select name="assigned_to" x-model="editTask.assigned_to" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->name }} ({{ $m->job_title ?: $m->staff_role }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الأولوية') }}</label>
                            <select name="priority" x-model="editTask.priority" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="low">{{ __('منخفضة') }}</option>
                                <option value="medium">{{ __('متوسطة') }}</option>
                                <option value="high">{{ __('عالية') }}</option>
                                <option value="urgent">{{ __('عاجلة') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الموعد النهائي') }}</label>
                            <input type="datetime-local" name="deadline_at" x-model="editTask.deadline_at" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('تصنيف الأرشيف (اختياري)') }}</label>
                        <select name="category_id" x-model="editTask.category_id" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('بدون تصنيف') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('سعر الخدمة بالشيكل (اختياري)') }}</label>
                        <input type="number" name="service_price" x-model="editTask.service_price" step="0.01" min="0" placeholder="{{ __('اتركه فارغاً لموظفي الأقسام') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        <p class="text-[10px] text-slate-400 mt-1.5">{{ __('خاص بالموظفين الخارجيين اللي بشتغلوا بالقطعة - المبلغ يُضاف لرصيدهم تلقائياً عند اعتماد المهمة.') }}</p>
                    </div>
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('حفظ التعديلات') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال رفض التسليم --}}
    <div x-show="rejectModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="rejectModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="rejectModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md pointer-events-auto">
                <div class="p-6 border-b border-slate-100">
                    <h3 class="font-black text-lg text-slate-900">{{ __('رفض التسليم') }}</h3>
                </div>
                <form :action="'/staff/manage/' + rejectTaskId + '/reject'" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('سبب الرفض / ملاحظات') }}</label>
                        <textarea name="rejection_reason" required rows="4" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-rose-500 text-white py-3.5 rounded-xl font-black text-sm hover:bg-rose-600 shadow-lg transition-all">{{ __('إرجاع المهمة للموظف') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
