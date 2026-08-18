@extends('layouts.admin')

@section('title', 'تذاكر خدمات الطلاب')
@section('breadcrumb', 'تذاكر الخدمات')

@section('content')
<div x-data="{
    createOpen: false,
    assignOpen: false,
    assignTarget: { id: null, studentId: '', assignTo: '' }
}" class="max-w-full mx-auto space-y-8">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-rose-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border-2 border-rose-200 text-rose-700 rounded-2xl p-4 font-bold text-sm space-y-1">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-slate-900">تذاكر خدمات الطلاب</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">أنشئ تذكرة لأي طلب خدمة حقيقي (تقديم/سيرة ذاتية/خطاب) ليأخذها الفريق</p>
        </div>
        <div class="flex gap-2">
            <form action="{{ route('admin.service-tickets.purge-files') }}" method="POST" onsubmit="return confirm('هيك رح يتم حذف كل ملفات التذاكر المكتملة نهائياً (بيانات الطالب + التسليمات). متأكد؟')">
                @csrf
                <button type="submit" class="bg-rose-50 text-rose-600 px-4 py-2.5 rounded-xl font-black text-xs hover:bg-rose-100 transition-all">🗑️ تفريغ ملفات المكتملة</button>
            </form>
            <button type="button" @click="createOpen = true" class="bg-gold-600 text-white px-5 py-2.5 rounded-xl font-black text-xs hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">+ تذكرة جديدة</button>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.service-tickets.index') }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ !$status ? 'bg-navy-900 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">الكل</a>
        <a href="{{ route('admin.service-tickets.index', ['status' => 'pending']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ $status === 'pending' ? 'bg-amber-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">قيد الانتظار ({{ $counts['pending'] }})</a>
        <a href="{{ route('admin.service-tickets.index', ['status' => 'claimed']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ $status === 'claimed' ? 'bg-sky-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">جاري العمل ({{ $counts['claimed'] }})</a>
        <a href="{{ route('admin.service-tickets.index', ['status' => 'submitted']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ $status === 'submitted' ? 'bg-purple-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">مراجعة ({{ $counts['submitted'] }})</a>
        <a href="{{ route('admin.service-tickets.index', ['status' => 'completed']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ $status === 'completed' ? 'bg-emerald-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">مكتملة ({{ $counts['completed'] }})</a>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr class="border-b border-slate-100">
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">الطالب</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">السعر</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">الحالة</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">المسؤول عنها</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">التاريخ</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($tickets as $ticket)
                    @php
                        $statusMap = [
                            'pending' => ['قيد الانتظار', 'amber'],
                            'claimed' => ['جاري العمل', 'sky'],
                            'submitted' => ['مراجعة', 'purple'],
                            'completed' => ['مكتملة', 'emerald'],
                        ];
                        [$sLabel, $sColor] = $statusMap[$ticket->status] ?? ['غير معروف', 'slate'];
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="p-5 font-black text-sm text-slate-800">#{{ $ticket->student_site_id }}</td>
                        <td class="p-5 text-xs font-bold text-slate-600">{{ $ticket->service_price ? $ticket->service_price . ' شيكل' : '-' }}</td>
                        <td class="p-5">
                            <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-{{ $sColor }}-50 text-{{ $sColor }}-600 border border-{{ $sColor }}-100">{{ $sLabel }}</span>
                            @if($ticket->status === 'submitted')
                                <div class="flex gap-1 mt-2">
                                    <form action="{{ route('admin.service-tickets.approve', $ticket) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-[9px] font-black bg-emerald-100 text-emerald-600 px-2 py-1 rounded-lg hover:bg-emerald-200 transition">اعتماد</button>
                                    </form>
                                    <form action="{{ route('admin.service-tickets.reject', $ticket) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-[9px] font-black bg-rose-100 text-rose-600 px-2 py-1 rounded-lg hover:bg-rose-200 transition">إرجاع للعمل</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                        <td class="p-5 text-xs font-bold text-slate-500">{{ $ticket->claimant->name ?? '— لم تُؤخذ بعد —' }}</td>
                        <td class="p-5 text-xs font-bold text-slate-400">{{ $ticket->created_at->diffForHumans() }}</td>
                        <td class="p-5">
                            <button type="button" @click="assignOpen = true; assignTarget = { id: {{ $ticket->id }}, studentId: @js($ticket->student_site_id), assignTo: {{ $ticket->claimed_by ?? 'null' }} }"
                                    class="px-4 py-2 bg-navy-900 text-white rounded-xl text-xs font-black hover:bg-navy-800 transition">
                                تعيين موظف
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="p-10 text-center text-slate-400 font-bold text-sm">لا توجد تذاكر مطابقة</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-50">{{ $tickets->links() }}</div>
    </div>

    {{-- مودال إنشاء تذكرة --}}
    <div x-show="createOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="createOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none overflow-y-auto">
            <div x-show="createOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg pointer-events-auto my-8">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">تذكرة خدمة جديدة</h3>
                    <button @click="createOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form action="{{ route('admin.service-tickets.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">رقم هوية الطالب بالموقع (إجباري) *</label>
                        <input type="text" name="student_site_id" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">سعر الخدمة بالشيكل (اختياري)</label>
                        <input type="number" name="service_price" min="0" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ملف بيانات الطالب (اختياري)</label>
                        <input type="file" name="student_data_file" class="w-full text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">رابط إضافي (اختياري)</label>
                        <input type="url" name="extra_link" placeholder="https://..." class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition" dir="ltr">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ملاحظات للموظف (اختياري)</label>
                        <textarea name="admin_notes" rows="3" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">تعيين مباشر لموظف معيّن (اختياري - وإلا تضل بمجموعة الطلبات المتاحة للكل)</label>
                        <select name="assign_to" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">— اتركها بمجموعة الطلبات المتاحة —</option>
                            @foreach($staffMembers as $sm)
                                <option value="{{ $sm->id }}">{{ $sm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">إنشاء التذكرة</button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال تعيين موظف --}}
    <div x-show="assignOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="assignOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="assignOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-sm pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900" x-text="'تعيين تذكرة طالب #' + assignTarget.studentId"></h3>
                    <button @click="assignOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form :action="'{{ url('/admin/service-tickets') }}/' + assignTarget.id + '/assign'" method="POST" class="p-6 space-y-4">
                    @csrf @method('PATCH')
                    <select name="assign_to" x-model="assignTarget.assignTo" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        <option value="">— إرجاع لمجموعة الطلبات المتاحة —</option>
                        @foreach($staffMembers as $sm)
                            <option value="{{ $sm->id }}">{{ $sm->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 transition-all">حفظ</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
