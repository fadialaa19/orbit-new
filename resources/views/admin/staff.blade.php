@extends('layouts.admin')

@section('title', 'حسابات نظام مهام الموظفين')
@section('breadcrumb', 'حسابات الموظفين')

@section('content')
<style>[x-cloak] { display: none !important; }</style>

<div x-data="{
    addModal: false,
    editModal: false,
    current: {},
}" class="max-w-6xl mx-auto space-y-6">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">حسابات نظام مهام الموظفين</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">نظام منفصل تماماً عن لوحة تحكم الموقع - الموظفون يسجلون دخولهم من <span dir="ltr" class="font-black">/staff/login</span></p>
        </div>
        <button @click="addModal = true" class="bg-navy-900 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-navy-800 transition shadow-lg flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            إضافة موظف
        </button>
    </div>

    @php
        $roleLabels = ['employee' => 'موظف', 'manager' => 'مدير المهام', 'monitor' => 'مراقب الأداء'];
    @endphp

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">الاسم</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">البريد الإلكتروني</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">اللقب الوظيفي</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">الدور</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">مرتبط بحساب أدمن</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">الحالة</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($staffMembers as $member)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-5"><p class="text-xs font-black text-slate-800">{{ $member->name }}</p></td>
                        <td class="px-6 py-5"><p class="text-xs font-bold text-slate-500" dir="ltr">{{ $member->email }}</p></td>
                        <td class="px-6 py-5"><p class="text-xs font-bold text-slate-600">{{ $member->job_title ?: '—' }}</p></td>
                        <td class="px-6 py-5">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg bg-navy-100 text-navy-700">{{ $roleLabels[$member->staff_role] ?? $member->staff_role }}</span>
                        </td>
                        <td class="px-6 py-5">
                            @if($member->linkedAdmin)
                                <span class="text-[10px] font-bold text-slate-600">🔗 {{ $member->linkedAdmin->name }}</span>
                            @else
                                <span class="text-[10px] text-slate-300 font-bold">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg {{ $member->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">{{ $member->status === 'active' ? 'نشط' : 'معطل' }}</span>
                        </td>
                        <td class="px-6 py-5 text-left">
                            <div class="flex items-center gap-2 justify-end">
                                <button @click="editModal = true; current = {{ json_encode($member->only(['id','name','email','job_title','staff_role','status','linked_admin_user_id']), JSON_UNESCAPED_UNICODE) }};"
                                        class="p-2 bg-gold-100 text-gold-600 rounded-xl hover:bg-gold-100 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <form action="{{ route('admin.staff.destroy', $member->id) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا الموظف؟ سيتم حذف كل مهامه أيضاً.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 bg-rose-50 text-rose-600 rounded-xl hover:bg-rose-100 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-slate-400 font-bold">لا يوجد موظفون بعد</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- مودال إضافة موظف --}}
    <div x-show="addModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="addModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="addModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="font-black text-lg text-slate-900">إضافة موظف جديد</h3>
                    <button @click="addModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">✕</button>
                </div>
                <form action="{{ route('admin.staff.store') }}" method="POST" class="p-6 space-y-4 overflow-y-auto">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الاسم</label>
                        <input type="text" name="name" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">البريد الإلكتروني</label>
                        <input type="email" name="email" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">كلمة المرور</label>
                        <input type="password" name="password" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">اللقب الوظيفي (اختياري)</label>
                        <input type="text" name="job_title" placeholder="مثلاً: مسؤول التسويق" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الدور</label>
                        <select name="staff_role" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="employee">موظف</option>
                            <option value="manager">مدير المهام (يعيّن ويعتمد المهام)</option>
                            <option value="monitor">مراقب أداء (قراءة فقط للوحة الأداء)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ربط بحساب أدمن (اختياري)</label>
                        <select name="linked_admin_user_id" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">بدون ربط</option>
                            @foreach($admins as $adminUser)
                                <option value="{{ $adminUser->id }}">{{ $adminUser->name }} ({{ $adminUser->email }})</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1">لو نفس الشخص عنده حساب أدمن، اربطه هون عشان يوصل للوحة مهامه بزر واحد من لوحة تحكمه بدون تسجيل دخول ثانٍ</p>
                    </div>
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 shadow-lg transition-all">إضافة الموظف</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال تعديل موظف --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="editModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="font-black text-lg text-slate-900">تعديل بيانات الموظف</h3>
                    <button @click="editModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">✕</button>
                </div>
                <form :action="'/admin/staff/' + current.id" method="POST" class="p-6 space-y-4 overflow-y-auto">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الاسم</label>
                        <input type="text" name="name" x-model="current.name" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">البريد الإلكتروني</label>
                        <input type="email" name="email" x-model="current.email" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">كلمة مرور جديدة (اتركها فارغة للإبقاء عليها)</label>
                        <input type="password" name="password" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">اللقب الوظيفي</label>
                        <input type="text" name="job_title" x-model="current.job_title" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الدور</label>
                            <select name="staff_role" x-model="current.staff_role" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="employee">موظف</option>
                                <option value="manager">مدير المهام</option>
                                <option value="monitor">مراقب أداء</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الحالة</label>
                            <select name="status" x-model="current.status" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="active">نشط</option>
                                <option value="inactive">معطل</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ربط بحساب أدمن (اختياري)</label>
                        <select name="linked_admin_user_id" x-model="current.linked_admin_user_id" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">بدون ربط</option>
                            @foreach($admins as $adminUser)
                                <option value="{{ $adminUser->id }}">{{ $adminUser->name }} ({{ $adminUser->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 shadow-lg transition-all">حفظ التعديلات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
