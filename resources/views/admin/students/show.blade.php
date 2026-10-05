@extends('layouts.admin')

@section('title', __('ملف الطالب'))
@section('breadcrumb', $student->name)

@section('content')
<div class="max-w-6xl mx-auto space-y-8">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.students.index') }}" class="flex items-center gap-2 text-slate-500 hover:text-gold-600 font-bold transition text-sm">
            <span>{{ __('العودة لقائمة الطلاب') }}</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
        @if(auth()->user()->role === 'super_admin' || in_array('students-edit-data', auth()->user()->permissions ?? []))
        <a href="{{ route('admin.students.edit-data', $student->id) }}" class="flex items-center gap-2 bg-gold-600 hover:bg-gold-700 text-white px-4 py-2 rounded-2xl font-black text-sm shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            <span>{{ __('تعديل بيانات الطالب') }}</span>
        </a>
        @endif
    </div>

    {{-- بطاقة رأس الملف --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8 flex flex-col md:flex-row items-center md:items-start gap-6 text-center md:text-right">
        @if($student->avatar)
            <img src="{{ $student->avatar }}" alt="{{ $student->name }}" class="w-24 h-24 rounded-2xl object-cover shadow-md">
        @else
            <div class="w-24 h-24 rounded-2xl bg-gradient-to-tr from-gold-600 to-gold-400 flex items-center justify-center text-white text-3xl font-black shadow-md">
                {{ mb_substr($student->name, 0, 1) }}
            </div>
        @endif

        <div class="flex-1">
            <div class="flex flex-wrap items-center justify-center md:justify-start gap-2">
                <h1 class="text-2xl font-black text-slate-900">{{ $student->name }}</h1>
                <span x-data="{ copied: false }" class="inline-flex items-center gap-1.5 bg-navy-100 text-navy-700 px-2.5 py-1 rounded-lg text-xs font-black">
                    <span dir="ltr">#ORB-{{ $student->id }}</span>
                    <button type="button" @click="navigator.clipboard.writeText('#ORB-{{ $student->id }}'); copied = true; setTimeout(() => copied = false, 1500)" class="hover:text-navy-900 transition" title="{{ __('نسخ المعرف') }}">
                        <template x-if="!copied">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        </template>
                        <template x-if="copied">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </template>
                    </button>
                </span>
            </div>
            @if($student->name_en)
                <p class="text-slate-400 font-bold text-sm">{{ $student->name_en }}</p>
            @endif
            <div class="flex flex-wrap justify-center md:justify-start gap-2 mt-3">
                @php
                    $statusMap = [
                        'active' => ['bg-emerald-100 text-emerald-700', 'نشط'],
                        'pending' => ['bg-amber-100 text-amber-700', 'بانتظار المراجعة'],
                        'inactive' => ['bg-rose-100 text-rose-700', 'معطل'],
                    ];
                    $current = $statusMap[$student->status] ?? ['bg-slate-100 text-slate-500', 'غير معروف'];
                @endphp
                <span class="px-3 py-1 rounded-full text-[10px] font-black {{ $current[0] }}">{{ $current[1] }}</span>
                @if($student->email_verified_at)
                    <span class="px-3 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-600">{{ __('إيميل مفعّل') }}</span>
                @else
                    <span class="px-3 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-500">{{ __('إيميل غير مفعّل') }}</span>
                @endif
                <form action="{{ route('admin.students.profile-completion', $student->id) }}" method="POST" class="flex items-center gap-2 bg-orange-50 border border-orange-100 rounded-xl px-2 py-1">@csrf @method('PATCH')<label class="text-[10px] font-black text-orange-700">{{ __('اكتمال الملف') }}</label><input type="number" name="profile_completion_override" min="0" max="100" value="{{ $student->profile_completion_override }}" placeholder="{{ $student->calculateProfileCompletion() }}" class="w-16 bg-white border border-orange-200 rounded-lg px-2 py-1 text-xs font-black outline-none" title="{{ __('اتركه فارغاً للحساب التلقائي') }}"><span class="text-xs font-black text-orange-600">%</span><button class="text-[10px] bg-orange-600 text-white px-2.5 py-1 rounded-lg font-black">{{ __('حفظ') }}</button></form>
                <span class="px-3 py-1 rounded-full text-[10px] font-black bg-navy-100 text-navy-700">⚡ {{ $student->xp ?? 0 }} XP</span>
            </div>
        </div>

        <div class="text-sm text-slate-500 font-bold space-y-1 md:text-left">
            <p>{{ $student->email }}</p>
            @if($student->phone)
                <p dir="ltr">{{ $student->phone }}</p>
            @endif
            <p class="text-xs text-slate-400">{{ __('عضو منذ') }} {{ $student->created_at->format('Y-m-d') }}</p>
        </div>
    </div>

    {{-- البيانات الشخصية --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8">
        <h2 class="text-lg font-black text-slate-900 mb-6">{{ __('البيانات الشخصية') }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach([
                'الجنس' => $student->gender,
                'تاريخ الميلاد' => optional($student->birthdate)->format('Y-m-d'),
                'الدولة' => $student->country,
                'المدينة' => $student->city,
                'رقم الهوية الوطنية' => $student->national_id,
                'رقم جواز السفر' => $student->passport_number,
                'دولة إصدار الجواز' => $student->passport_country,
                'تاريخ انتهاء الجواز' => optional($student->passport_expiry)->format('Y-m-d'),
            ] as $label => $value)
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-100/50">
                    <p class="text-[10px] text-slate-400 font-bold uppercase mb-1">{{ $label }}</p>
                    <p class="text-sm font-black text-slate-700">{{ $value ?: '—' }}</p>
                </div>
            @endforeach
        </div>
        @if($student->bio)
            <div class="mt-6">
                <p class="text-[10px] text-slate-400 font-bold uppercase mb-2">{{ __('نبذة') }}</p>
                <p class="text-sm font-bold text-slate-600 leading-relaxed">{{ $student->bio }}</p>
            </div>
        @endif
    </div>

    {{-- المسيرة التعليمية --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8 space-y-8">
        <h2 class="text-lg font-black text-slate-900">{{ __('المسيرة التعليمية') }}</h2>

        <div>
            <h3 class="text-sm font-black text-gold-600 mb-3">{{ __('الثانوية العامة') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach([
                    'المدرسة' => $student->high_school_name,
                    'الدولة' => $student->high_school_country,
                    'سنة التخرج' => $student->high_school_year,
                    'الفرع' => $student->high_school_branch,
                    'المعدل' => $student->high_school_gpa,
                ] as $label => $value)
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100/50">
                        <p class="text-[10px] text-slate-400 font-bold uppercase mb-1">{{ $label }}</p>
                        <p class="text-sm font-black text-slate-700">{{ $value ?: '—' }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        @if($student->diploma_institute || $student->diploma_degree)
        <div>
            <h3 class="text-sm font-black text-gold-600 mb-3">{{ __('الدبلوم') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach([
                    'المعهد' => $student->diploma_institute,
                    'الدولة' => $student->diploma_country,
                    'التخصص' => $student->diploma_degree,
                    'سنة التخرج' => $student->diploma_year,
                    'المعدل' => $student->diploma_gpa,
                ] as $label => $value)
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100/50">
                        <p class="text-[10px] text-slate-400 font-bold uppercase mb-1">{{ $label }}</p>
                        <p class="text-sm font-black text-slate-700">{{ $value ?: '—' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($student->bachelor_university || $student->bachelor_degree)
        <div>
            <h3 class="text-sm font-black text-gold-600 mb-3">{{ __('البكالوريوس') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach([
                    'الجامعة' => $student->bachelor_university,
                    'الدولة' => $student->bachelor_country,
                    'التخصص' => $student->bachelor_degree,
                    'سنة التخرج' => $student->bachelor_year,
                    'المعدل' => $student->bachelor_gpa,
                ] as $label => $value)
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100/50">
                        <p class="text-[10px] text-slate-400 font-bold uppercase mb-1">{{ $label }}</p>
                        <p class="text-sm font-black text-slate-700">{{ $value ?: '—' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($student->master_university || $student->master_degree)
        <div>
            <h3 class="text-sm font-black text-gold-600 mb-3">{{ __('الماجستير') }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach([
                    'الجامعة' => $student->master_university,
                    'الدولة' => $student->master_country,
                    'التخصص' => $student->master_degree,
                    'سنة التخرج' => $student->master_year,
                    'المعدل' => $student->master_gpa,
                ] as $label => $value)
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100/50">
                        <p class="text-[10px] text-slate-400 font-bold uppercase mb-1">{{ $label }}</p>
                        <p class="text-sm font-black text-slate-700">{{ $value ?: '—' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if(is_array($student->languages) && count($student->languages))
        <div>
            <h3 class="text-sm font-black text-gold-600 mb-3">{{ __('اللغات') }}</h3>
            <div class="flex flex-wrap gap-3">
                @foreach($student->languages as $lang)
                    <span class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-2 text-xs font-bold text-slate-600">
                        {{ $lang['name'] ?? '' }} @if(!empty($lang['level'] ?? $lang['cert'] ?? null)) ({{ $lang['level'] ?? $lang['cert'] }}) @endif
                    </span>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- المستندات --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8">
        <h2 class="text-lg font-black text-slate-900 mb-6">{{ __('المستندات المرفوعة') }}</h2>

        @if($documents->isEmpty())
            <p class="text-sm font-bold text-slate-400">{{ __('لم يرفع الطالب أي مستندات بعد.') }}</p>
        @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @php
                $statusMap = [
                    'pending' => ['bg-amber-100 text-amber-700', 'قيد المراجعة'],
                    'approved' => ['bg-emerald-100 text-emerald-700', 'مقبول'],
                    'rejected' => ['bg-rose-100 text-rose-700', 'مرفوض'],
                ];
            @endphp
            @foreach($documents as $document)
                @php $docStatus = $statusMap[$document->status] ?? $statusMap['pending']; @endphp
                <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100/50 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-black text-slate-700">{{ $document->label }}</p>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full {{ $docStatus[0] }}">{{ $docStatus[1] }}</span>
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <a href="{{ $document->url }}" target="_blank" class="text-xs font-black text-gold-600 hover:underline">{{ __('عرض ↗') }}</a>
                            @if(auth()->user()->role === 'super_admin' || in_array('students-documents', auth()->user()->permissions ?? []))
                            <form action="{{ route('admin.students.documents.delete', [$student->id, $document->id]) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستند نهائياً؟ سيحتاج الطالب لرفعه من جديد.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-black text-rose-500 hover:underline" title="{{ __('حذف المستند') }}">{{ __('حذف 🗑️') }}</button>
                            </form>
                            @endif
                        </div>
                    </div>

                    @if($document->status === 'rejected' && $document->admin_note)
                        <p class="text-xs font-bold text-rose-500">{{ __('سبب الرفض:') }} {{ $document->admin_note }}</p>
                    @endif

                    @if(auth()->user()->role === 'super_admin' || in_array('students-documents', auth()->user()->permissions ?? []))
                    <form action="{{ route('admin.students.documents.status', [$student->id, $document->id]) }}" method="POST" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="status" value="approved" class="flex-1 bg-emerald-50 text-emerald-600 hover:bg-emerald-100 rounded-xl py-2 text-xs font-black transition">{{ __('قبول') }}</button>
                        <button type="button" onclick="document.getElementById('reject-note-{{ $document->id }}').classList.toggle('hidden')" class="flex-1 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-xl py-2 text-xs font-black transition">{{ __('رفض') }}</button>
                    </form>

                    <div id="reject-note-{{ $document->id }}" class="hidden">
                        <form action="{{ route('admin.students.documents.status', [$student->id, $document->id]) }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="rejected">
                            <input type="text" name="admin_note" placeholder="{{ __('سبب الرفض (اختياري)') }}" class="flex-1 bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
                            <button type="submit" class="bg-rose-600 text-white rounded-xl px-4 py-2 text-xs font-black hover:bg-rose-700 transition">{{ __('تأكيد الرفض') }}</button>
                        </form>
                    </div>
                    @endif
                </div>
            @endforeach
        </div>
        @endif

        {{-- رفع مستند من الأدمن مباشرة (بديل عن مشاركة رابط درايف خارجي) - صلاحية
             منفصلة (students-documents) عن صلاحية الطلاب العامة. --}}
        @if(auth()->user()->role === 'super_admin' || in_array('students-documents', auth()->user()->permissions ?? []))
        <div class="mt-6 pt-6 border-t border-slate-100">
            <h3 class="text-sm font-black text-slate-700 mb-3">{{ __('رفع مستند جديد للطالب') }}</h3>
            <form action="{{ route('admin.students.documents.upload', $student->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-stretch gap-3">
                @csrf
                <input type="text" name="label" required placeholder="{{ __('اسم المستند (مثال: قبول جامعي)') }}" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-gold-500">
                <select name="category" class="bg-slate-50 border-0 rounded-2xl px-3 py-3 text-xs font-bold"><option value="">{{ __('مستند إضافي') }}</option><option value="passport">{{ __('جواز السفر') }}</option><option value="national_id">{{ __('الهوية الشخصية') }}</option><option value="high_school_cert">{{ __('شهادة الثانوية') }}</option><option value="birth_cert">{{ __('شهادة الميلاد') }}</option><option value="cv">{{ __('السيرة الذاتية') }}</option></select><input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="flex-1 bg-slate-50 border-0 rounded-2xl px-4 py-3 text-xs font-bold">
                <button type="submit" class="bg-navy-900 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-navy-800 transition shrink-0">{{ __('رفع المستند') }}</button>
            </form>
            <p class="text-[10px] text-slate-400 mt-2">{{ __('المستندات المرفوعة من الأدمن تُعتبر مقبولة تلقائياً.') }}</p>
        </div>
        @endif
    </div>

</div>
@endsection
