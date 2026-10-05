@extends('layouts.admin')

@section('title', __('حسابات نظام مهام الموظفين'))
@section('breadcrumb', __('حسابات الموظفين'))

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
            {{ __(session('success')) }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">{{ __('حسابات نظام مهام الموظفين') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('نظام منفصل تماماً عن لوحة تحكم الموقع - الموظفون يسجلون دخولهم من') }} <span dir="ltr" class="font-black">/staff/login</span></p>
        </div>
        <button @click="addModal = true" class="bg-navy-900 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-navy-800 transition shadow-lg flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            {{ __('إضافة موظف') }}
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
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الاسم') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('البريد الإلكتروني') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('اللقب الوظيفي') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الدور') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('مرتبط بحساب أدمن') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الرصيد') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الحالة') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase text-left">{{ __('الإجراءات') }}</th>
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
                        <td class="px-6 py-5"><p class="text-xs font-black text-gold-700">{{ number_format((float) $member->balance, 2) }} ₪</p></td>
                        <td class="px-6 py-5">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg {{ $member->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">{{ $member->status === 'active' ? 'نشط' : 'معطل' }}</span>
                        </td>
                        <td class="px-6 py-5 text-left">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('admin.staff.tasks-report', $member->id) }}" title="{{ __('تصدير تقرير المهام المسعّرة') }}" class="p-2 bg-slate-100 text-slate-500 rounded-xl hover:bg-slate-200 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H8a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v9a2 2 0 01-2 2z"></path></svg>
                                </a>
                                <button @click="editModal = true; current = {{ json_encode($member->only(['id','name','email','job_title','staff_role','status','linked_admin_user_id','show_on_site','can_access_archive','can_access_tickets','balance']), JSON_UNESCAPED_UNICODE) }};"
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
                    <tr><td colspan="8" class="px-6 py-10 text-center text-slate-400 font-bold">{{ __('لا يوجد موظفون بعد') }}</td></tr>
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
                    <h3 class="font-black text-lg text-slate-900">{{ __('إضافة موظف جديد') }}</h3>
                    <button @click="addModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">✕</button>
                </div>
                <form action="{{ route('admin.staff.store') }}" method="POST" class="p-6 space-y-4 overflow-y-auto">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الاسم') }}</label>
                        <input type="text" name="name" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('البريد الإلكتروني') }}</label>
                        <input type="email" name="email" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('كلمة المرور') }}</label>
                        <div class="relative" x-data="{ pwShow: false }">
                            <input type="password" :type="pwShow ? 'text' : 'password'" name="password" required dir="ltr" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                                <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('اللقب الوظيفي (اختياري)') }}</label>
                        <input type="text" name="job_title" placeholder="{{ __('مثلاً: مسؤول التسويق') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الدور') }}</label>
                        <select name="staff_role" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="employee">{{ __('موظف') }}</option>
                            <option value="manager">{{ __('مدير المهام (يعيّن ويعتمد المهام)') }}</option>
                            <option value="monitor">{{ __('مراقب أداء (قراءة فقط للوحة الأداء)') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ربط بحساب أدمن (اختياري)') }}</label>
                        <select name="linked_admin_user_id" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach($admins as $adminUser)
                                <option value="{{ $adminUser->id }}">{{ $adminUser->name }} ({{ $adminUser->email }})</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1">{{ __('لو نفس الشخص عنده حساب أدمن، اربطه هون عشان يوصل للوحة مهامه بزر واحد من لوحة تحكمه بدون تسجيل دخول ثانٍ') }}</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الرصيد الابتدائي بالشيكل (اختياري)') }}</label>
                        <input type="number" name="balance" step="0.01" min="0" value="0" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <label class="flex items-center gap-3 bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 cursor-pointer">
                        <input type="checkbox" name="show_on_site" value="1" class="w-4 h-4 rounded text-gold-600">
                        <span class="text-xs font-bold text-slate-600">{{ __('إظهار هذا الموظف (صورته واسمه) للعامة على الموقع') }}</span>
                    </label>
                    <label class="flex items-center gap-3 bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 cursor-pointer">
                        <input type="checkbox" name="can_access_archive" value="1" class="w-4 h-4 rounded text-gold-600">
                        <span class="text-xs font-bold text-slate-600">{{ __('إعطاء وصول لأرشيف التقارير (عرض ورفع مستنداته هو فقط)') }}</span>
                    </label>
                    <label class="flex items-center gap-3 bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 cursor-pointer">
                        <input type="checkbox" name="can_access_tickets" value="1" class="w-4 h-4 rounded text-gold-600">
                        <span class="text-xs font-bold text-slate-600">{{ __('إعطاء وصول لتذاكر خدمات الطلاب (المطالبة بالتذاكر وتسليمها)') }}</span>
                    </label>
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 shadow-lg transition-all">{{ __('إضافة الموظف') }}</button>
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
                    <h3 class="font-black text-lg text-slate-900">{{ __('تعديل بيانات الموظف') }}</h3>
                    <button @click="editModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">✕</button>
                </div>
                <form :action="'/admin/staff/' + current.id" method="POST" class="p-6 space-y-4 overflow-y-auto">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الاسم') }}</label>
                        <input type="text" name="name" x-model="current.name" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('البريد الإلكتروني') }}</label>
                        <input type="email" name="email" x-model="current.email" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('كلمة مرور جديدة (اتركها فارغة للإبقاء عليها)') }}</label>
                        <div class="relative" x-data="{ pwShow: false }">
                            <input type="password" :type="pwShow ? 'text' : 'password'" name="password" dir="ltr" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                                <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('اللقب الوظيفي') }}</label>
                        <input type="text" name="job_title" x-model="current.job_title" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الدور') }}</label>
                            <select name="staff_role" x-model="current.staff_role" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="employee">{{ __('موظف') }}</option>
                                <option value="manager">{{ __('مدير المهام') }}</option>
                                <option value="monitor">{{ __('مراقب أداء') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الحالة') }}</label>
                            <select name="status" x-model="current.status" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="active">{{ __('نشط') }}</option>
                                <option value="inactive">{{ __('معطل') }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ربط بحساب أدمن (اختياري)') }}</label>
                        <select name="linked_admin_user_id" x-model="current.linked_admin_user_id" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach($admins as $adminUser)
                                <option value="{{ $adminUser->id }}">{{ $adminUser->name }} ({{ $adminUser->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الرصيد الحالي بالشيكل') }}</label>
                        <input type="number" name="balance" x-model="current.balance" step="0.01" min="0" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        <p class="text-[10px] text-slate-400 mt-1">{{ __('يزيد تلقائياً عند اعتماد مهام مسعّرة - عدّله يدوياً هون لأي تسوية (سحب، دفعة، إلخ)') }}</p>
                    </div>
                    <label class="flex items-center gap-3 bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 cursor-pointer">
                        <input type="checkbox" name="show_on_site" value="1" x-model="current.show_on_site" class="w-4 h-4 rounded text-gold-600">
                        <span class="text-xs font-bold text-slate-600">{{ __('إظهار هذا الموظف (صورته واسمه) للعامة على الموقع') }}</span>
                    </label>
                    <label class="flex items-center gap-3 bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 cursor-pointer">
                        <input type="checkbox" name="can_access_archive" value="1" x-model="current.can_access_archive" class="w-4 h-4 rounded text-gold-600">
                        <span class="text-xs font-bold text-slate-600">{{ __('إعطاء وصول لأرشيف التقارير (عرض ورفع مستنداته هو فقط)') }}</span>
                    </label>
                    <label class="flex items-center gap-3 bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 cursor-pointer">
                        <input type="checkbox" name="can_access_tickets" value="1" x-model="current.can_access_tickets" class="w-4 h-4 rounded text-gold-600">
                        <span class="text-xs font-bold text-slate-600">{{ __('إعطاء وصول لتذاكر خدمات الطلاب (المطالبة بالتذاكر وتسليمها)') }}</span>
                    </label>
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 shadow-lg transition-all">{{ __('حفظ التعديلات') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
