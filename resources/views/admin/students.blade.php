@extends('layouts.admin')

@section('title', __('إدارة الطلاب'))
@section('breadcrumb', __('الطلاب'))

@section('content')
<div x-data="{ 
    addModal: {{ request()->routeIs('*.create') ? 'true' : 'false' }}, 
    editModal: false,
    exportModal: false,
    currentUser: {} 
}" class="max-w-full mx-auto">
    
    @if(session('success'))
        <div x-data="{ show: true }" 
             x-show="show" 
             x-init="setTimeout(() => show = false, 3000)"
             x-transition.duration.500ms
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] mb-4 p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            {{ __(session('success')) }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 mb-8">
        <div>
            <h1 class="text-2xl font-black text-slate-900 leading-tight">{{ __('إدارة الطلاب') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('عرض وتحليل بيانات جميع المنتسبين للنظام') }}</p>
        </div>
        <div class="flex items-center gap-3">
            @if(auth()->user()->role === 'super_admin' || in_array('export-reports', auth()->user()->permissions ?? []))
            <button type="button" @click="exportModal = true" class="bg-white text-slate-700 border border-slate-200 px-6 py-3 rounded-2xl font-black text-sm shadow-sm hover:bg-orange-50 hover:border-orange-200 transition-all flex items-center gap-2">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                {{ __('تصدير التقارير') }}
            </button>
            @endif
            <button @click="addModal = true" class="bg-gold-600 text-white px-6 py-3 rounded-2xl font-black text-sm shadow-lg shadow-gold-100 hover:bg-gold-700 hover:-translate-y-0.5 transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"></path></svg>
                {{ __('إضافة طالب جديد') }}
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-gold-100 text-gold-600 rounded-xl flex items-center justify-center font-black text-xl">Σ</div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-tighter">{{ __('الإجمالي') }}</p>
                <p class="text-xl font-black text-slate-800">{{ $stats['total'] }}</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center font-black">✓</div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-tighter">{{ __('نشط') }}</p>
                <p class="text-xl font-black text-emerald-600">{{ $stats['active'] }}</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center font-black">!</div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-tighter">{{ __('بانتظار المراجعة') }}</p>
                <p class="text-xl font-black text-amber-600">{{ $stats['pending'] }}</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center font-black">X</div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-tighter">{{ __('معطل') }}</p>
                <p class="text-xl font-black text-rose-600">{{ $stats['inactive'] }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-50">
            <form action="{{ route('admin.students.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-[minmax(220px,1fr)_220px_auto] gap-3 items-center">
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('ابحث بالاسم أو البريد أو المعرّف...') }}" class="w-full bg-slate-50 border border-slate-100 focus:bg-white focus:border-orange-300 rounded-xl px-10 py-2.5 text-xs font-bold transition-all outline-none">
                    <svg class="w-4 h-4 text-slate-400 absolute right-4 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <select name="account_state" class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-orange-300">
                    <option value="">{{ __('كل حالات الحساب') }}</option>
                    <option value="active" @selected(request('account_state') === 'active')>{{ __('نشط ومفعّل') }}</option>
                    <option value="pending" @selected(request('account_state') === 'pending')>{{ __('بانتظار المراجعة') }}</option>
                    <option value="inactive" @selected(request('account_state') === 'inactive')>{{ __('غير نشط') }}</option>
                    <option value="unverified" @selected(request('account_state') === 'unverified')>{{ __('بحاجة لتفعيل البريد') }}</option>
                </select>
                <div class="flex gap-2">
                    <button class="bg-orange-600 text-white px-5 py-2.5 rounded-xl text-xs font-black">{{ __('تطبيق') }}</button>
                    @if(request()->hasAny(['search', 'account_state']))<a href="{{ route('admin.students.index') }}" class="bg-slate-100 text-slate-500 px-4 py-2.5 rounded-xl text-xs font-black">{{ __('مسح') }}</a>@endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('المعرف') }}</th>
                        <th class="px-6 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الطالب') }}</th>
                        <th class="px-6 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('البريد الإلكتروني') }}</th>
                        <th class="px-6 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">{{ __('اكتمال الملف') }}</th>
                        <th class="px-6 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">{{ __('الحالة') }}</th>
                        <th class="px-6 py-4 text-[11px] font-black text-slate-400 uppercase tracking-widest text-left">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($students as $student)
                    <tr class="hover:bg-slate-50/50 transition-all group">
                        <td class="px-6 py-4">
                            <span class="font-black text-sm text-slate-800">#ORB-{{ $student->id }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if($student->avatar)
                                    <img src="{{ $student->avatar }}" alt="{{ $student->name }}" class="w-10 h-10 rounded-xl object-cover shadow-sm">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-gold-600 to-gold-400 flex items-center justify-center text-white font-black shadow-sm">
                                        {{ mb_substr($student->name, 0, 1) }}
                                    </div>
                                @endif
                                <p class="font-bold text-slate-800 text-sm">{{ $student->name }} @if($student->account_verified_at)<span class="text-blue-500" aria-label="{{ __('حساب موثق') }}">✓</span>@endif</p>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm font-bold text-slate-500">{{ $student->email }}</td>
                        <td class="px-6 py-4">
                            @php
                                $completion = $student->calculateProfileCompletion();
                            @endphp
                            <div class="min-w-[110px]">
                                <div class="flex justify-between text-[10px] font-black mb-1"><span class="text-slate-400">{{ __('الملف') }}</span><span class="text-gold-600">{{ $completion }}%</span></div>
                                <div class="h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-gradient-to-l from-gold-500 to-orange-500 rounded-full" style="width: {{ $completion }}%"></div></div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @php
                                $statusMap = [
                                    'active' => ['bg-emerald-100 text-emerald-700', 'نشط'],
                                    'pending' => ['bg-amber-100 text-amber-700', 'بانتظار المراجعة'],
                                    'inactive' => ['bg-rose-100 text-rose-700', 'معطل']
                                ];
                                $current = $statusMap[$student->status] ?? ['bg-slate-100', 'غير معروف'];
                            @endphp
                            <span class="px-3 py-1 rounded-full text-[10px] font-black {{ $current[0] }}">
                                {{ $current[1] }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-1 justify-end">
                                <form action="{{ route('admin.verifications.review', $student) }}" method="POST" class="inline">@csrf<input type="hidden" name="status" value="{{ $student->account_verified_at ? 'revoked' : 'approved' }}"><button class="p-2 text-blue-500 font-bold" title="{{ $student->account_verified_at ? __('سحب التوثيق') : __('توثيق الحساب') }}">{{ $student->account_verified_at ? '✓−' : '✓+' }}</button></form>
                                @unless($student->email_verified_at)
                                <form action="{{ route('admin.students.verify-email', $student->id) }}" method="POST" class="inline" onsubmit="return confirm('تفعيل حساب هذا الطالب يدوياً بدون تأكيد الإيميل؟')">
                                    @csrf
                                    <button type="submit" title="{{ __('تفعيل الحساب يدوياً') }}" class="p-2 text-slate-400 hover:text-emerald-600 transition-all">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    </button>
                                </form>
                                @endunless
                                <a href="{{ route('admin.students.show', $student->id) }}"
                                   title="{{ __('عرض الملف الكامل') }}"
                                   class="p-2 text-slate-400 hover:text-navy-700 transition-all">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </a>
                                <button @click="currentUser = {{ $student }}; $refs.editForm.action = '/admin/students/' + {{ $student->id }}; editModal = true"
                                        title="{{ __('تعديل') }}"
                                        class="p-2 text-slate-400 hover:text-gold-600 transition-all">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>

                                <form action="{{ route('admin.students.destroy', $student->id) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا الطالب نهائياً؟')">
                                    @csrf 
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 transition-all">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-6 bg-slate-50/50 border-t border-slate-50">
            {{ $students->links() }}
        </div>
    </div>

    <div x-show="exportModal" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.outside="exportModal = false" class="bg-white w-full max-w-2xl rounded-[2rem] p-7 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-5"><div><h2 class="text-xl font-black text-slate-900">{{ __('اختيار بيانات التقرير') }}</h2><p class="text-xs text-slate-400 mt-1">{{ __('سيحتوي ملف CSV على الحقول المحددة فقط.') }}</p></div><button type="button" @click="exportModal = false" class="text-slate-400 text-xl">×</button></div>
            <form action="{{ route('admin.dashboard.export-students') }}" method="GET">
                @php $exportFields = ['id'=>'معرّف الطالب','name'=>'الاسم','name_en'=>'الاسم بالإنجليزية','email'=>'البريد الإلكتروني','phone'=>'الهاتف','status'=>'حالة الحساب','profile_completion'=>'اكتمال الملف','country'=>'الدولة','city'=>'المدينة','national_id'=>'رقم الهوية','passport_number'=>'رقم الجواز','degree'=>'الدرجة العلمية','field_of_study'=>'مجال الدراسة','university'=>'الجامعة','graduation_year'=>'سنة التخرج','xp'=>'نقاط XP','created_at'=>'تاريخ التسجيل']; @endphp
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($exportFields as $key => $label)<label class="flex items-center gap-2 bg-slate-50 border border-slate-100 rounded-xl p-3 text-xs font-bold cursor-pointer hover:border-orange-200"><input type="checkbox" name="fields[]" value="{{ $key }}" @checked(in_array($key, ['name','email'])) class="accent-orange-600">{{ $label }}</label>@endforeach
                </div>
                <div class="flex gap-3 mt-6"><button type="submit" class="flex-1 bg-orange-600 text-white py-3 rounded-xl font-black text-sm">{{ __('تصدير الحقول المحددة') }}</button><a href="{{ route('admin.dashboard.export-students') }}" class="px-5 py-3 bg-slate-100 text-slate-600 rounded-xl font-black text-sm">{{ __('التقرير الكامل') }}</a></div>
            </form>
        </div>
    </div>

    <div x-show="addModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm">
        <div @click.away="addModal = false" class="bg-white w-full max-w-md rounded-[2rem] p-8 shadow-2xl animate-in zoom-in-95 duration-200">
            <h2 class="text-xl font-black text-slate-900 mb-6">{{ __('إضافة طالب جديد') }}</h2>
            <form action="{{ route('admin.students.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('الاسم الكامل') }}</label>
                    <input type="text" name="name" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('البريد الإلكتروني') }}</label>
                    <input type="email" name="email" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('كلمة المرور') }}</label>
                    <div class="relative" x-data="{ pwShow: false }">
                        <input type="password" :type="pwShow ? 'text' : 'password'" name="password" required class="w-full bg-slate-50 border border-slate-100 rounded-xl py-3 pl-10 pr-4 text-sm font-bold outline-none focus:border-gold-300">
                        <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 left-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                            <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('الحالة') }}</label>
                    <select name="status" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none cursor-pointer">
                        <option value="active">{{ __('نشط') }}</option>
                        <option value="pending">{{ __('قيد الانتظار') }}</option>
                        <option value="inactive">{{ __('معطل') }}</option>
                    </select>
                </div>
                <div class="flex gap-2 pt-4">
                    <button type="submit" class="flex-1 bg-gold-600 text-white py-3 rounded-xl font-black text-xs shadow-lg hover:bg-gold-700 transition">{{ __('حفظ الطالب') }}</button>
                    <button type="button" @click="addModal = false" class="flex-1 bg-slate-50 text-slate-400 py-3 rounded-xl font-black text-xs">{{ __('إلغاء') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="editModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm">
        <div @click.away="editModal = false" class="bg-white w-full max-w-md rounded-[2rem] p-8 shadow-2xl">
            <h2 class="text-xl font-black text-slate-900 mb-6">{{ __('تعديل بيانات الطالب') }}</h2>
            <form x-ref="editForm" method="POST" class="space-y-4">
                @csrf 
                @method('PUT')
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('الاسم الكامل') }}</label>
                    <input type="text" name="name" x-model="currentUser.name" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('البريد الإلكتروني') }}</label>
                    <input type="email" name="email" x-model="currentUser.email" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('كلمة المرور (اختياري)') }}</label>
                    <div class="relative" x-data="{ pwShow: false }">
                        <input type="password" :type="pwShow ? 'text' : 'password'" name="password" placeholder="{{ __('اتركها فارغة للأبقاء على القديمة') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl py-3 pl-10 pr-4 text-sm font-bold outline-none">
                        <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 left-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                            <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase block mb-1">{{ __('الحالة') }}</label>
                    <select name="status" x-model="currentUser.status" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none">
                        <option value="active">{{ __('نشط') }}</option>
                        <option value="pending">{{ __('قيد الانتظار') }}</option>
                        <option value="inactive">{{ __('معطل') }}</option>
                    </select>
                </div>
                <div class="flex gap-2 pt-4">
                    <button type="submit" class="flex-1 bg-gold-600 text-white py-3 rounded-xl font-black text-xs shadow-lg hover:bg-gold-700 transition">{{ __('تحديث البيانات') }}</button>
                    <button type="button" @click="editModal = false" class="flex-1 bg-slate-50 text-slate-400 py-3 rounded-xl font-black text-xs">{{ __('إلغاء') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
