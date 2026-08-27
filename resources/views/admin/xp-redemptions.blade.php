@extends('layouts.admin')

@section('title', 'طلبات استبدال نقاط XP')
@section('breadcrumb', 'متجر استبدال XP')

@section('content')
<div x-data="{
    statusModalOpen: false,
    target: { id: null, name: '', service: '', cost: 0, notes: '', status: 'pending' },
    serviceModalOpen: false,
    addServiceModalOpen: false,
    editingService: { id: null, name: '', description: '', xp_cost: 0, icon: '', icon_image: null, sort_order: 0, is_active: true },
    chatOpenId: null,
    openStatusFor(id, name, service, cost, notes, status) {
        this.target = { id, name, service, cost, notes: notes || '', status };
        this.statusModalOpen = true;
    },
    openServiceFor(service) {
        this.editingService = { ...service };
        this.serviceModalOpen = true;
    }
}" class="max-w-full mx-auto space-y-8">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-rose-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black text-slate-900">طلبات استبدال نقاط XP</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">راجع طلبات الطلاب من متجر الخدمات وتابع حالتها</p>
        </div>
        <button type="button" @click="addServiceModalOpen = true" class="bg-navy-900 text-white px-5 py-2.5 rounded-xl font-black text-xs hover:bg-navy-800 transition-all shrink-0">
            + إضافة خدمة جديدة
        </button>
    </div>

    {{-- شرائط الحالة --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.xp-redemptions.index') }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ !$status ? 'bg-navy-900 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">
            الكل
        </a>
        <a href="{{ route('admin.xp-redemptions.index', ['status' => 'pending']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 {{ $status === 'pending' ? 'bg-amber-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">
            قيد الانتظار <span class="opacity-80">({{ $counts['pending'] }})</span>
        </a>
        <a href="{{ route('admin.xp-redemptions.index', ['status' => 'in_progress']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 {{ $status === 'in_progress' ? 'bg-sky-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">
            جاري العمل <span class="opacity-80">({{ $counts['in_progress'] }})</span>
        </a>
        <a href="{{ route('admin.xp-redemptions.index', ['status' => 'completed']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 {{ $status === 'completed' ? 'bg-emerald-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">
            مكتملة <span class="opacity-80">({{ $counts['completed'] }})</span>
        </a>
        <a href="{{ route('admin.xp-redemptions.index', ['status' => 'rejected']) }}" class="px-4 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 {{ $status === 'rejected' ? 'bg-rose-500 text-white' : 'bg-white border border-slate-100 text-slate-500 hover:bg-slate-50' }}">
            مرفوضة <span class="opacity-80">({{ $counts['rejected'] }})</span>
        </a>
    </div>

    {{-- جدول الطلبات --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr class="border-b border-slate-100">
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">الطالب</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">الخدمة</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">التكلفة</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">الحالة</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">تاريخ الطلب</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($requests as $req)
                    @php
                        $statusMap = [
                            'pending' => ['قيد الانتظار', 'amber'],
                            'in_progress' => ['جاري العمل', 'sky'],
                            'completed' => ['مكتملة', 'emerald'],
                            'rejected' => ['مرفوضة', 'rose'],
                        ];
                        [$statusLabel, $statusColor] = $statusMap[$req->status] ?? ['غير معروف', 'slate'];
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="p-5">
                            <p class="font-black text-sm text-slate-800">{{ $req->user->name ?? 'طالب محذوف' }}</p>
                            <p class="text-[11px] text-slate-400 font-bold">{{ $req->user->email ?? '' }}</p>
                        </td>
                        <td class="p-5">
                            <span class="inline-block px-2 py-0.5 rounded-lg text-[10px] font-black bg-slate-100 text-slate-500 mb-1">{{ $req->reference }}</span>
                            <p class="font-bold text-sm text-slate-700">{{ $req->title ?: $req->service_name_snapshot }}</p>
                            @if($req->title)
                                <p class="text-[11px] text-slate-400 font-bold">{{ $req->service_name_snapshot }}</p>
                            @endif
                            @if($req->student_notes)
                                <p class="text-[11px] text-slate-400 font-bold mt-0.5 max-w-xs truncate" title="{{ $req->student_notes }}">📝 {{ $req->student_notes }}</p>
                            @endif
                        </td>
                        <td class="p-5">
                            <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-gold-50 text-gold-700 border border-gold-100">⚡ {{ $req->xp_cost_snapshot }} XP</span>
                        </td>
                        <td class="p-5">
                            <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-{{ $statusColor }}-50 text-{{ $statusColor }}-600 border border-{{ $statusColor }}-100">{{ $statusLabel }}</span>
                        </td>
                        <td class="p-5 text-xs font-bold text-slate-400">{{ $req->created_at->diffForHumans() }}</td>
                        <td class="p-5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button"
                                        @click="openStatusFor({{ $req->id }}, @js($req->user->name ?? 'طالب محذوف'), @js($req->service_name_snapshot), {{ $req->xp_cost_snapshot }}, @js($req->admin_notes), @js($req->status))"
                                        class="px-4 py-2 bg-navy-900 text-white rounded-xl text-xs font-black hover:bg-navy-800 transition">
                                    تحديث الحالة
                                </button>
                                <button type="button" @click="chatOpenId = {{ $req->id }}"
                                        class="px-4 py-2 bg-slate-50 text-slate-600 rounded-xl text-xs font-black hover:bg-slate-100 transition flex items-center gap-1.5">
                                    💬 محادثة
                                    @if($req->messages->count())
                                        <span class="text-[10px] bg-navy-900 text-white rounded-full w-4 h-4 flex items-center justify-center">{{ $req->messages->count() }}</span>
                                    @endif
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="p-10 text-center text-slate-400 font-bold text-sm">لا توجد طلبات مطابقة</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-50">{{ $requests->links() }}</div>
    </div>

    {{-- كتالوج الخدمات --}}
    <div>
        <h3 class="font-black text-slate-800 mb-4">خدمات المتجر ({{ $services->count() }})</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($services as $service)
            <div class="bg-white rounded-[1.5rem] border border-slate-100 shadow-sm p-5 {{ !$service->is_active ? 'opacity-50' : '' }}">
                <div class="flex items-start justify-between mb-3">
                    @if($service->icon_image)
                        <img src="{{ $service->icon_image }}" alt="" class="w-9 h-9 rounded-xl object-cover border border-slate-100">
                    @else
                        <span class="text-2xl">{{ $service->icon }}</span>
                    @endif
                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-black {{ $service->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">
                        {{ $service->is_active ? 'مفعّلة' : 'معطّلة' }}
                    </span>
                </div>
                <p class="font-black text-sm text-slate-800 mb-1">{{ $service->name }}</p>
                <p class="text-[11px] text-slate-400 font-bold mb-3 line-clamp-2">{{ $service->description }}</p>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-gold-600">⚡ {{ $service->xp_cost }} XP</span>
                    <button type="button" @click="openServiceFor({{ json_encode($service->toArray()) }})"
                            class="text-[11px] font-black text-slate-500 hover:text-navy-900 transition">تعديل</button>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- مودال تحديث حالة الطلب --}}
    <div x-show="statusModalOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="statusModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="statusModalOpen" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-black text-lg text-slate-900">تحديث حالة الطلب</h3>
                        <p class="text-xs font-bold text-slate-400 mt-1" x-text="target.name + ' · ' + target.service + ' · ' + target.cost + ' XP'"></p>
                    </div>
                    <button @click="statusModalOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form :action="'{{ url('/admin/xp-redemptions') }}/' + target.id" method="POST" class="p-6 space-y-4">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الحالة الجديدة</label>
                        <select name="status" x-model="target.status" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="pending">قيد الانتظار</option>
                            <option value="in_progress">جاري العمل</option>
                            <option value="completed">مكتملة</option>
                            <option value="rejected">مرفوضة (استرجاع تلقائي للنقاط)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ملاحظات إدارية (اختياري)</label>
                        <textarea name="admin_notes" x-model="target.notes" rows="3" placeholder="أي تفاصيل تخص متابعة الطلب..."
                                  class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">
                        حفظ التحديث
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال تعديل خدمة --}}
    <div x-show="serviceModalOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="serviceModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="serviceModalOpen" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">تعديل الخدمة</h3>
                    <button @click="serviceModalOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form :action="'{{ url('/admin/xp-redemptions/services') }}/' + editingService.id" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf @method('PATCH')
                    <div class="grid grid-cols-4 gap-2">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الأيقونة</label>
                            <input type="text" name="icon" x-model="editingService.icon" maxlength="10" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-3 py-3 text-center text-lg focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div class="col-span-3">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">اسم الخدمة</label>
                            <input type="text" name="name" x-model="editingService.name" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">صورة مخصصة للأيقونة (اختياري - بتحل محل الإيموجي أعلاه)</label>
                        <template x-if="editingService.icon_image">
                            <div class="flex items-center gap-3 mb-2">
                                <img :src="editingService.icon_image" class="w-10 h-10 rounded-xl object-cover border border-slate-100">
                                <label class="flex items-center gap-2 text-[11px] font-bold text-rose-500 cursor-pointer">
                                    <input type="checkbox" name="remove_icon_image" value="1" @change="editingService.icon_image = null" class="accent-rose-500">
                                    إزالة الصورة الحالية
                                </label>
                            </div>
                        </template>
                        <input type="url" name="icon_image_url" placeholder="https://... رابط صورة" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition mb-2">
                        <input type="file" name="icon_image_file" accept="image/*" class="w-full text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الوصف</label>
                        <textarea name="description" x-model="editingService.description" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">التكلفة (XP)</label>
                            <input type="number" name="xp_cost" x-model="editingService.xp_cost" required min="1" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ترتيب العرض</label>
                            <input type="number" name="sort_order" x-model="editingService.sort_order" min="0" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="is_active" x-model="editingService.is_active" class="peer sr-only">
                        <div class="w-10 h-6 bg-slate-200 peer-checked:bg-emerald-500 rounded-full transition-all relative after:content-[''] after:absolute after:top-0.5 after:right-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:-translate-x-4"></div>
                        <span class="text-xs font-black text-slate-600">مفعّلة (تظهر للطلاب)</span>
                    </label>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">
                        حفظ التعديلات
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال إضافة خدمة --}}
    <div x-show="addServiceModalOpen" x-cloak class="fixed inset-0 z-[100]">
        <div @click="addServiceModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="addServiceModalOpen" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">إضافة خدمة جديدة</h3>
                    <button @click="addServiceModalOpen = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form action="{{ route('admin.xp-redemptions.services.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-4 gap-2">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الأيقونة</label>
                            <input type="text" name="icon" maxlength="10" placeholder="🎁" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-3 py-3 text-center text-lg focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div class="col-span-3">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">اسم الخدمة</label>
                            <input type="text" name="name" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">صورة مخصصة للأيقونة (اختياري - بتحل محل الإيموجي أعلاه)</label>
                        <input type="url" name="icon_image_url" placeholder="https://... رابط صورة" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition mb-2">
                        <input type="file" name="icon_image_file" accept="image/*" class="w-full text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">مفتاح فريد (بالإنجليزي، بدون مسافات)</label>
                        <input type="text" name="key" required placeholder="e.g. essay_review" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition" dir="ltr">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الوصف</label>
                        <textarea name="description" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">التكلفة (XP)</label>
                            <input type="number" name="xp_cost" required min="1" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ترتيب العرض</label>
                            <input type="number" name="sort_order" min="0" value="0" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 transition-all">
                        إضافة الخدمة
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودالات محادثة كل طلب - واحد لكل طلب بالصفحة الحالية، بيتفتح لما
         chatOpenId يساوي id الطلب --}}
    @foreach($requests as $req)
    <div x-show="chatOpenId === {{ $req->id }}" x-cloak class="fixed inset-0 z-[100]">
        <div @click="chatOpenId = null" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none overflow-y-auto">
            <div x-show="chatOpenId === {{ $req->id }}" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg pointer-events-auto my-8 flex flex-col max-h-[85vh]">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <div>
                        <h3 class="font-black text-lg text-slate-900">{{ $req->reference }}</h3>
                        <p class="text-xs font-bold text-slate-400 mt-1">{{ $req->user->name ?? 'طالب محذوف' }} · {{ $req->service_name_snapshot }}</p>
                    </div>
                    <button @click="chatOpenId = null" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                {{-- تسمية المحادثة --}}
                <form action="{{ route('admin.xp-redemptions.title', $req) }}" method="POST" class="px-6 pt-4 flex gap-2 shrink-0">
                    @csrf @method('PATCH')
                    <input type="text" name="title" value="{{ $req->title }}" placeholder="اسم مخصص للمحادثة (اختياري)"
                           class="flex-1 bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="submit" class="px-4 py-2.5 bg-slate-100 text-slate-600 rounded-xl text-xs font-black hover:bg-slate-200 transition">حفظ الاسم</button>
                </form>

                {{-- قائمة الرسائل --}}
                <div class="flex-1 overflow-y-auto px-6 py-4 space-y-3">
                    @forelse($req->messages as $msg)
                        @php $fromAdmin = $msg->sender_type === 'admin'; @endphp
                        <div class="flex flex-col {{ $fromAdmin ? 'items-start' : 'items-end' }}">
                            <div class="max-w-[80%] rounded-2xl px-4 py-2.5 {{ $fromAdmin ? 'bg-navy-900 text-white rounded-bl-sm' : 'bg-slate-100 text-slate-800 rounded-br-sm' }}">
                                @if($msg->message_text)
                                    <p class="text-xs font-bold leading-relaxed">{{ $msg->message_text }}</p>
                                @endif
                                @if($msg->file_path)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($msg->file_path) }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-[11px] font-black {{ $fromAdmin ? 'text-orange-300' : 'text-orange-600' }} mt-1 hover:underline">
                                        📎 عرض الملف المرفق
                                    </a>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 mt-1 px-1">
                                <span class="text-[10px] font-bold text-slate-400">{{ $msg->sender->name ?? ($fromAdmin ? 'الإدارة' : 'الطالب') }} · {{ $msg->created_at->diffForHumans() }}</span>
                                <form action="{{ route('admin.xp-redemptions.messages.destroy', $msg) }}" method="POST" onsubmit="return confirm('حذف هذه الرسالة نهائياً؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-[10px] font-black text-rose-400 hover:text-rose-600 transition">حذف</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-xs font-bold text-slate-400 py-8">لا توجد رسائل بعد - ابدأ المحادثة مع الطالب.</p>
                    @endforelse
                </div>

                {{-- إرسال رسالة جديدة --}}
                <form action="{{ route('admin.xp-redemptions.messages.store', $req) }}" method="POST" enctype="multipart/form-data" class="p-6 border-t border-slate-100 shrink-0 space-y-2">
                    @csrf
                    <textarea name="message_text" rows="2" placeholder="اكتب رسالتك للطالب..."
                              class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    <div class="flex items-center gap-2">
                        <input type="file" name="file" class="flex-1 text-[11px] font-bold">
                        <button type="submit" class="px-5 py-2.5 bg-gold-600 text-white rounded-xl text-xs font-black hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all shrink-0">إرسال</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
