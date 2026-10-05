@extends('layouts.admin')

@section('title', __('تعديل بيانات الطالب'))
@section('breadcrumb', 'تعديل بيانات: ' . $student->name)

@section('content')
<div class="max-w-5xl mx-auto space-y-8">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.students.show', $student->id) }}" class="flex items-center gap-2 text-slate-500 hover:text-gold-600 font-bold transition text-sm">
            <span>{{ __('العودة لملف الطالب') }}</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
    </div>

    <div class="bg-amber-50 border border-amber-100 text-amber-700 rounded-2xl p-4 text-xs font-bold">
        {{ __('✏️ هذه الصفحة تسمح لك كأدمن بتعبئة/تعديل بيانات الطالب الشخصية والتعليمية نيابة عنه (مثلاً أثناء مكالمة مساعدة)، دون الحاجة لتسجيل الدخول بحسابه.') }}
    </div>

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl p-5 font-bold text-sm">
            <p class="font-black mb-2">{{ __('تعذّر حفظ التعديلات:') }}</p>
            <ul class="list-disc pr-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.students.update-data', $student->id) }}" method="POST" enctype="multipart/form-data" x-data="{ has_diploma: {{ $student->diploma_institute ? 'true' : 'false' }}, has_bachelor: {{ $student->bachelor_university ? 'true' : 'false' }}, has_master: {{ $student->master_university ? 'true' : 'false' }} }">
        @csrf
        @method('PUT')

        <div class="space-y-8">

            {{-- البيانات الشخصية --}}
            <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8">
                <h2 class="text-lg font-black text-slate-900 mb-6">{{ __('البيانات الشخصية') }}</h2>

                <div class="flex items-center gap-4 mb-6">
                    <div class="w-16 h-16 rounded-2xl overflow-hidden shrink-0 bg-gradient-to-tr from-gold-600 to-gold-400 flex items-center justify-center text-white text-2xl font-black">
                        @if($student->avatar)
                            <img src="{{ $student->avatar }}" class="w-full h-full object-cover">
                        @else
                            {{ mb_substr($student->name, 0, 1) }}
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('الصورة الشخصية') }}</label>
                        <input type="file" name="avatar" id="student_avatar_input" accept="image/*" class="w-full text-xs font-bold text-slate-500 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                        <p class="text-[10px] text-slate-400 mt-1">{{ __('مفيدة لو الطالب بعتلك صورته الشخصية مباشرة (واتساب/إيميل) بدل ما يرفعها بنفسه.') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('الاسم الكامل') }}</label>
                        <input type="text" name="name" value="{{ old('name', $student->name) }}" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('الاسم بالإنجليزية') }}</label>
                        <input type="text" name="name_en" value="{{ old('name_en', $student->name_en) }}" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('الجنس') }}</label>
                        <select name="gender" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                            <option value="">{{ __('غير محدد') }}</option>
                            <option value="male" @selected(old('gender', $student->{{ __('gender) === \'male\')>ذكر') }}</option>
                            <option value="female" @selected(old('gender', $student->{{ __('gender) === \'female\')>أنثى') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('رقم الهاتف') }}</label>
                        <input type="text" name="phone" value="{{ old('phone', $student->phone) }}" dir="ltr" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold text-right focus:ring-2 focus:ring-gold-500">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('تاريخ الميلاد') }}</label>
                        <input type="date" name="birthdate" value="{{ old('birthdate', optional($student->birthdate)->format('Y-m-d')) }}" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('الدولة') }}</label>
                        <input type="text" name="country" value="{{ old('country', $student->country) }}" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('المدينة') }}</label>
                        <input type="text" name="city" value="{{ old('city', $student->city) }}" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                    </div>
                </div>

                <div class="bg-gold-100 border border-gold-100 rounded-3xl p-6 mt-6">
                    <h3 class="text-gold-600 font-black mb-4">{{ __('المعلومات التعريفية') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('رقم الهوية') }}</label>
                            <input type="text" name="national_id" value="{{ old('national_id', $student->national_id) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('رقم جواز السفر') }}</label>
                            <input type="text" name="passport_number" value="{{ old('passport_number', $student->passport_number) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('تاريخ انتهاء جواز السفر') }}</label>
                            <input type="date" name="passport_expiry" value="{{ old('passport_expiry', optional($student->passport_expiry)->format('Y-m-d')) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('دولة إصدار جواز السفر') }}</label>
                            <input type="text" name="passport_country" value="{{ old('passport_country', $student->passport_country) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                    </div>
                </div>

                <div class="mt-6">
                    <label class="block text-slate-500 font-bold mb-2 text-sm">{{ __('نبذة (Bio)') }}</label>
                    <textarea name="bio" rows="3" class="w-full bg-slate-50 border-0 rounded-2xl p-4 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">{{ old('bio', $student->bio) }}</textarea>
                </div>
            </div>

            {{-- المسيرة التعليمية --}}
            <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-8 space-y-8">
                <h2 class="text-lg font-black text-slate-900">{{ __('المسيرة التعليمية') }}</h2>

                {{-- الثانوية --}}
                <div class="bg-red-50 border border-red-100 rounded-3xl p-6">
                    <h3 class="text-red-600 font-black mb-4">{{ __('الثانوية العامة') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('المدرسة') }}</label>
                            <input type="text" name="high_school_name" value="{{ old('high_school_name', $student->high_school_name) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-red-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                            <input type="text" name="high_school_country" value="{{ old('high_school_country', $student->high_school_country) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-red-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                            <input type="number" name="high_school_year" value="{{ old('high_school_year', $student->high_school_year) }}" min="1950" max="2030" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-red-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('التخصص/الفرع') }}</label>
                            <input type="text" name="high_school_branch" value="{{ old('high_school_branch', $student->high_school_branch) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-red-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                            <input type="number" name="high_school_gpa" value="{{ old('high_school_gpa', $student->high_school_gpa) }}" step="0.01" min="0" max="100" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-red-500">
                        </div>
                    </div>
                </div>

                {{-- الدبلوم --}}
                <div class="bg-amber-50 border border-amber-100 rounded-3xl p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-amber-600 font-black">{{ __('الدبلوم') }}</h3>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="has_diploma" class="w-4 h-4 text-amber-600 rounded">
                            <span class="text-amber-700 text-xs font-bold">{{ __('لدى الطالب دبلوم') }}</span>
                        </label>
                    </div>
                    <div x-show="has_diploma" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('المعهد/الجامعة') }}</label>
                            <input type="text" name="diploma_institute" value="{{ old('diploma_institute', $student->diploma_institute) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                            <input type="text" name="diploma_country" value="{{ old('diploma_country', $student->diploma_country) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                            <input type="number" name="diploma_year" value="{{ old('diploma_year', $student->diploma_year) }}" min="1950" max="2030" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('التخصص') }}</label>
                            <input type="text" name="diploma_degree" value="{{ old('diploma_degree', $student->diploma_degree) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                            <input type="number" name="diploma_gpa" value="{{ old('diploma_gpa', $student->diploma_gpa) }}" step="0.01" min="0" max="100" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-amber-500">
                        </div>
                    </div>
                </div>

                {{-- البكالوريوس --}}
                <div class="bg-blue-50 border border-blue-100 rounded-3xl p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-blue-600 font-black">{{ __('البكالوريوس') }}</h3>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="has_bachelor" class="w-4 h-4 text-blue-600 rounded">
                            <span class="text-blue-700 text-xs font-bold">{{ __('لدى الطالب بكالوريوس') }}</span>
                        </label>
                    </div>
                    <div x-show="has_bachelor" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('الجامعة') }}</label>
                            <input type="text" name="bachelor_university" value="{{ old('bachelor_university', $student->bachelor_university) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                            <input type="text" name="bachelor_country" value="{{ old('bachelor_country', $student->bachelor_country) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                            <input type="number" name="bachelor_year" value="{{ old('bachelor_year', $student->bachelor_year) }}" min="1950" max="2030" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('التخصص') }}</label>
                            <input type="text" name="bachelor_degree" value="{{ old('bachelor_degree', $student->bachelor_degree) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                            <input type="number" name="bachelor_gpa" value="{{ old('bachelor_gpa', $student->bachelor_gpa) }}" step="0.01" min="0" max="100" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>

                {{-- الماجستير --}}
                <div class="bg-gold-100 border border-gold-100 rounded-3xl p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-gold-600 font-black">{{ __('الماجستير') }}</h3>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="has_master" class="w-4 h-4 text-gold-600 rounded">
                            <span class="text-gold-700 text-xs font-bold">{{ __('لدى الطالب ماجستير') }}</span>
                        </label>
                    </div>
                    <div x-show="has_master" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('الجامعة') }}</label>
                            <input type="text" name="master_university" value="{{ old('master_university', $student->master_university) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                            <input type="text" name="master_country" value="{{ old('master_country', $student->master_country) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                            <input type="number" name="master_year" value="{{ old('master_year', $student->master_year) }}" min="1950" max="2030" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('التخصص') }}</label>
                            <input type="text" name="master_degree" value="{{ old('master_degree', $student->master_degree) }}" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                            <input type="number" name="master_gpa" value="{{ old('master_gpa', $student->master_gpa) }}" step="0.01" min="0" max="100" class="w-full bg-white border-0 rounded-2xl p-3 text-slate-700 font-bold focus:ring-2 focus:ring-gold-500">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-gradient-to-r from-gold-600 to-gold-700 text-white px-12 py-4 rounded-3xl font-black shadow-xl hover:shadow-gold-300 hover:scale-105 transition-all duration-300">
                    {{ __('حفظ التغييرات') }}
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('student_avatar_input');
    if (!input) return;
    input.addEventListener('change', function () {
        const file = input.files[0];
        if (!file) return;
        const isHeic = /\.(heic|heif)$/i.test(file.name) || /^image\/hei[cf]/i.test(file.type || '');
        if (isHeic) {
            alert('صيغة HEIC (صيغة صور آيفون الافتراضية) غير مدعومة. من فضلك حوّل الصورة إلى JPEG أو PNG أولاً ثم أعد رفعها.');
            input.value = '';
        }
    });
});
</script>
@endsection
