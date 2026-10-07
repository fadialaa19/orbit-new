@extends('layouts.admin')

@section('title', __('إدارة المنح'))
@section('breadcrumb', __('المنح الدراسية'))

@section('content')

<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script src="{{ asset('assets/js/rich-text-editor.js') }}?v=1"></script>

@php
    $canEditScholarships = auth()->user()->role === 'super_admin' || in_array('scholarships', auth()->user()->permissions ?? []);
@endphp

<div class="max-w-full mx-auto space-y-6" x-data="{ activeTab: '{{ request()->routeIs('*.create') ? 'builder' : 'list' }}' }">

    @if(session('success'))
        <div class="bg-emerald-500 text-white p-4 rounded-2xl font-black text-sm shadow-lg shadow-emerald-100 flex items-center gap-3 animate-in fade-in slide-in-from-top-4 duration-300">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            {{ __(session('success')) }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 bg-white p-6 rounded-[2rem] shadow-sm border border-slate-50">
        <div>
            <h1 class="text-xl font-black text-slate-800 tracking-tight flex items-center gap-2">
                <span class="text-gold-500">🎓</span>  {{ __('إدارة المنح الدراسية') }}
            </h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('قم بنشر منح جديدة وتعديلها أو توليد الأقسام بالذكاء الاصطناعي') }}</p>
        </div>

        @if($canEditScholarships)
        <div class="flex flex-wrap items-center gap-2 bg-slate-50 p-1.5 rounded-2xl border border-slate-100 w-full lg:w-auto">
            <form action="{{ route('admin.scholarships.trash.expired') }}" method="POST" onsubmit="return confirm('نقل المنح التي انتهى موعدها فقط إلى السلة؟')">@csrf<button class="px-4 py-2.5 rounded-xl text-xs font-black text-rose-600 hover:bg-rose-50">{{ __('حذف المنح المنتهية') }}</button></form>
            <a href="{{ route('admin.scholarships.trash') }}" class="px-4 py-2.5 rounded-xl text-xs font-black text-slate-500 hover:bg-white">{{ __('🗑 سلة المحذوفات') }}</a>
            <button @click="activeTab = 'list'" :class="activeTab === 'list' ? 'bg-white text-gold-600 shadow-sm font-black' : 'text-slate-400 font-bold hover:text-slate-600'" class="flex-1 lg:flex-none px-6 py-2.5 rounded-xl text-xs transition-all flex items-center justify-center gap-2">
                {{ __('📋 قائمة المنح الحالية') }}
            </button>
            <button @click="activeTab = 'builder'" :class="activeTab === 'builder' ? 'bg-white text-gold-600 shadow-sm font-black' : 'text-slate-400 font-bold hover:text-slate-600'" class="flex-1 lg:flex-none px-6 py-2.5 rounded-xl text-xs transition-all flex items-center justify-center gap-2">
                {{ __('✨ منشئ المنح الذكي') }}
            </button>
        </div>
        @endif
    </div>

    <div x-show="activeTab === 'list'" class="bg-white rounded-[2rem] shadow-sm border border-slate-50 overflow-hidden">
        <div class="p-6 border-b border-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="text-sm font-black text-slate-700">{{ __('قائمة المنح المنشورة بالموقع') }}</h2>
            <div class="flex items-center gap-3">
                <form method="GET" class="relative">
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="{{ __('🔍 ابحث باسم المنحة أو الجامعة أو الدولة...') }}" class="w-full sm:w-72 bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 transition-all">
                </form>
                <span class="bg-slate-50 border text-slate-500 font-black text-[10px] px-3 py-1 rounded-full whitespace-nowrap">{{ __('العدد الإجمالي:') }} {{ $stats['total'] }}</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-50 text-[11px] font-black text-slate-400 uppercase tracking-wider">
                        <th class="p-5">{{ __('الأولوية') }}</th>
                        <th class="p-5">{{ __('المنحة والجامعة') }}</th>
                        <th class="p-5">{{ __('الدولة') }}</th>
                        <th class="p-5">{{ __('المرحلة') }}</th>
                        <th class="p-5">{{ __('القيمة المالية') }}</th>
                        <th class="p-5">{{ __('الموعد النهائي') }}</th>
                        <th class="p-5">{{ __('الحالة') }}</th>
                        <th class="p-5 text-left">{{ __('العمليات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 text-sm font-bold text-slate-600">
                    @forelse($scholarships as $item)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="p-5">
                            <form action="{{ route('admin.scholarships.priority', $item) }}" method="POST" class="flex items-center gap-1.5">
                                @csrf @method('PATCH')
                                <input type="number" name="priority" value="{{ $item->priority }}" min="1"
                                       class="w-14 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-black text-center focus:border-gold-400 focus:bg-white outline-none transition">
                                <button type="submit" class="p-1.5 bg-slate-100 hover:bg-gold-100 hover:text-gold-700 text-slate-400 rounded-lg transition" title="{{ __('حفظ الأولوية') }}">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            </form>
                        </td>
                        <td class="p-5">
                            <div class="flex items-center gap-3">
                                @if($item->logo_image)
                                    <img src="{{ $item->logo_image }}" class="w-10 h-10 rounded-xl object-contain border bg-white p-1">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-gold-100 text-gold-500 font-black flex items-center justify-center text-xs">🎓</div>
                                @endif
                                <div>
                                    <div class="font-black text-slate-800 text-sm">{{ $item->title_ar }}</div><p class="text-xs text-slate-500">{{ __('نشر بواسطة') }}: {{ $item->creator?->name ?? __('غير مسجل') }}</p>
                                    <div class="text-[11px] text-slate-400 font-medium mt-0.5">{{ $item->university }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="p-5 text-xs font-black text-slate-500">{{ $item->country }}</td>
                        <td class="p-5">
                            <div class="flex flex-wrap gap-1 max-w-[140px]">
                                @foreach($item->categories_list as $cat)
                                    <span class="px-2.5 py-1 bg-slate-100 rounded-lg text-[10px] font-black text-slate-600 whitespace-nowrap">{{ \App\Models\Scholarship::categoryLabelFor($cat) }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="p-5 text-xs font-black text-gold-600">{{ $item->financial_value ?? 'غير محدد' }}</td>
                        <td class="p-5 text-xs text-slate-500">{{ $item->deadline }}</td>
                        <td class="p-5">
                            @if(($item->status ?? 'active') == 'active')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">{{ __('● نشط') }}</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-600 border border-rose-100">{{ __('● مغلق') }}</span>
                            @endif
                        </td>
                        <td class="p-5 text-left">
                            <div class="flex items-center justify-end gap-2" x-data="{ copied: false }">
                                <button type="button" @click="navigator.clipboard.writeText('{{ route('guest.scholarships.show', $item) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                    class="p-2 bg-slate-50 hover:bg-navy-100 hover:text-navy-700 text-slate-400 rounded-xl border transition-all" title="{{ __('نسخ رابط صفحة المنحة') }}">
                                    <span x-show="!copied">🔗</span>
                                    <span x-show="copied" x-cloak class="text-emerald-600">✅</span>
                                </button>
                                <a href="{{ route('admin.scholarships.show', $item) }}" class="p-2 bg-slate-50 hover:bg-navy-100 hover:text-navy-700 text-slate-400 rounded-xl border transition-all" title="{{ __('عرض التفاصيل الكاملة') }}">👁️</a>
                                @if($canEditScholarships)
                                @if(auth()->user()->isSuperAdmin() || in_array('scholarships-process', auth()->user()->permissions ?? []))
                                    <a href="{{ route('admin.scholarships.process.index', $item) }}" class="p-2 border rounded-xl" title="{{ __('آلية التقديم') }}">🔐</a>
                                @endif
                                <a href="{{ route('admin.scholarships.edit', $item) }}" class="p-2 bg-slate-50 hover:bg-gold-100 hover:text-gold-600 text-slate-400 rounded-xl border transition-all">✏️</a>
                                @if(auth()->user()->isSuperAdmin() || in_array('scholarships-delete', auth()->user()->permissions ?? []))
                                <form action="{{ route('admin.scholarships.destroy', $item) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه المنحة نهائياً؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 bg-slate-50 hover:bg-rose-50 hover:text-rose-600 text-slate-400 rounded-xl border transition-all">🗑️</button>
                                </form>
                                @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-10 text-center font-bold text-slate-400 text-xs">{{ __('لا يوجد أي منح دراسية مضافة حالياً.') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($scholarships->hasPages())
        <div class="p-5 border-t border-slate-50 bg-slate-50/50">
            {{ $scholarships->links() }}
        </div>
        @endif
    </div>

    @if($canEditScholarships)
    <div x-show="activeTab === 'builder'" class="bg-white rounded-[2rem] shadow-sm border border-slate-50 overflow-hidden">
        <form action="{{ route('admin.scholarships.store') }}" method="POST" id="scholarshipForm" enctype="multipart/form-data">
            @csrf
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-0 divide-y lg:divide-y-0 lg:divide-x lg:divide-x-reverse divide-slate-100">
                
                <div class="lg:col-span-8 p-8 space-y-8">

                    <div class="bg-gradient-to-br from-navy-900 to-navy-800 rounded-[1.5rem] p-6 shadow-lg space-y-4">
                        <h3 class="text-sm font-black text-white flex items-center gap-2">
                            <span class="text-gold-400">🤖</span> {{ __('تعبئة تلقائية من نص خام بالذكاء الاصطناعي') }}
                        </h3>
                        <p class="text-xs text-slate-300 font-bold leading-relaxed">
                            {{ __('الصق أي نص عن المنحة (من موقع الجامعة، ملف، أو رسالة) وخلي الذكاء الاصطناعي يقرأه ويوزّع بياناته على كل حقول النموذج تلقائياً، بما فيها العنوان والجامعة والموعد النهائي والأقسام النصية.') }}
                        </p>
                        <textarea id="raw_text_input" rows="6" placeholder="{{ __('الصق النص الخام هنا...') }}"
                                  class="w-full bg-white/10 border border-white/10 rounded-xl px-4 py-3 text-sm font-bold text-white placeholder-slate-400 outline-none focus:border-gold-400 transition-all resize-y"></textarea>
                        <button type="button" onclick="autofillFromRawText()" id="autofillBtn"
                                class="w-full bg-gold-500 text-white font-black py-3.5 rounded-2xl text-xs hover:bg-gold-400 transition-all shadow-lg shadow-gold-500/20 flex items-center justify-center gap-2">
                            <svg id="autofillIcon" class="w-4 h-4 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span id="autofillText">{{ __('تعبئة كل الحقول تلقائياً') }}</span>
                        </button>
                    </div>

                    <div class="bg-white rounded-[1.5rem] border border-slate-100 p-6 shadow-sm space-y-6">
                        <h3 class="text-sm font-black text-slate-800 pb-3 border-b border-slate-50 flex items-center gap-2">
                            <span class="text-gold-500">📝</span> {{ __('البيانات الأساسية للمنحة') }}
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('عنوان المنحة (بالعربية)') }}</label>
                                <div class="relative flex gap-2">
                                    <input type="text" name="title_ar" id="title_ar" required placeholder="{{ __('مثال: منحة جامعة اكسفورد للتميز الدراسي والبحث العلمي') }}" class="flex-1 bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                                    <button type="button" onclick="generateAllSections()" id="aiGenerateBtn" class="bg-amber-100 text-amber-700 px-4 py-2 rounded-xl font-black text-[10px] uppercase flex items-center gap-2 hover:bg-amber-200 transition-all border border-amber-200 shrink-0">
                                        <svg id="aiIcon" class="w-4 h-4 text-amber-600 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                        <span id="aiText">{{ __('توليد الأقسام ذكياً') }}</span>
                                    </button>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">Scholarship Title (English)</label>
                                <input type="text" name="title_en" required placeholder="Example: Oxford University Excellence Scholarship for International Students" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all text-left">
                            </div>

                            <div class="md:col-span-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('القيمة المالية والتمويل (للإظهار في الكارد)') }}</label>
                                <input type="text" name="financial_value" placeholder="{{ __('مثال: تمويل كامل يشمل الرسوم، السكن، وراتب شهري 1200$') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                            </div>

                            <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 border border-slate-100 rounded-xl px-5 py-3">
                                <input type="checkbox" name="is_fully_funded" id="is_fully_funded" value="1" class="w-5 h-5 rounded-lg border-slate-200 text-gold-600 focus:ring-gold-500 transition-all">
                                <label for="is_fully_funded" class="text-xs font-bold text-slate-600 cursor-pointer">{{ __('منحة ممولة بالكامل (تشمل الرسوم والمعيشة وبقية النفقات بوضوح) - حدد فقط لو فعلاً كذلك، وإلا اتركها فارغة لتظهر كـ"جزئياً ممولة"') }}</label>
                            </div>

                            <div>
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('عدد المتقدمين الافتراضي') }}</label>
                                <input type="number" name="applicants_count" value="0" min="0" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                            </div>

                            <div>
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('الحد الأدنى للمعدل (اختياري)') }}</label>
                                <input type="number" name="min_gpa" step="0.1" min="0" max="100" placeholder="{{ __('مثال: 80') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                                <p class="text-[10px] text-slate-400 mt-1">{{ __('بيُستخدم لحساب نسبة توافق الطالب بدقة - سيبه فاضي لو مفيش حد أدنى محدد') }}</p>
                            </div>

                            <div>
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('الكلمات المفتاحية الموصى بها لكارد المنحة') }}</label>
                                <input type="text" name="recommended_tags" placeholder="{{ __('ممولة كاملاً, هندسة, بدون آيلتس') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                                <p class="text-[10px] text-slate-400 mt-1">{{ __('افصل بين الكلمات بفاصلة لسهولة القراءة') }}</p>
                            </div>

                            <div>
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('الدولة') }}</label>
                                <input type="text" name="country" id="country" required placeholder="{{ __('المملكة المتحدة') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                            </div>
                            <div>
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('الجامعة المانحة') }}</label>
                                <input type="text" name="university" id="university" required placeholder="{{ __('جامعة أكسفورد - Oxford') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 mt-4 block tracking-widest">{{ __('رابط موقع الجامعة (اختياري)') }}</label>
                                <input type="url" name="university_url" placeholder="https://www.university.edu" dir="ltr" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-orange-300 outline-none text-left">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('الموعد النهائي للتقديم') }}</label>
                                <input type="date" name="deadline" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                            </div>
                            <div>
                                <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('التصنيف والمرحلة الدراسية (يمكن اختيار أكثر من مرحلة)') }}</label>
                                <div class="grid grid-cols-2 gap-2" id="category-checkboxes">
                                    @foreach(['Bachelor' => 'بكالوريوس (Undergraduate)', 'Master' => 'ماجستير (Postgraduate Master)', 'PhD' => 'دكتوراه (PhD / Doctoral)', 'Short Course' => 'كورسات قصيرة وزمالات'] as $key => $label)
                                    <label class="flex items-center gap-2 bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-xs font-bold cursor-pointer hover:border-gold-300 transition-all has-[:checked]:border-gold-400 has-[:checked]:bg-gold-50">
                                        <input type="checkbox" name="categories[]" value="{{ $key }}" class="category-checkbox w-4 h-4 rounded text-gold-600 focus:ring-gold-500" {{ $key === 'Bachelor' ? 'checked' : '' }}>
                                        {{ $label }}
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('رابط التقديم المباشر (خارجي)') }}</label>
                            <input type="url" name="application_url" placeholder="https://www.ox.ac.uk/admissions/apply" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all text-left">
                        </div>

                        <div>
                            <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('رابط "التقديم عن طريقنا" (واتساب / تيليجرام)') }}</label>
                            <input type="url" name="apply_via_us_link" placeholder="https://wa.me/9705xxxxxxx" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all text-left">
                        </div>

                        <div>
                            <label class="text-[11px] font-black text-slate-400 uppercase mb-2 block tracking-widest">{{ __('سعر خدمة "التقديم عن طريقنا" (₪)') }}</label>
                            <input type="number" name="price" min="0" step="1" placeholder="{{ __('مثال: 150') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-5 py-3 text-sm font-bold focus:border-gold-300 outline-none transition-all">
                            <p class="text-[10px] text-slate-400 mt-1.5">{{ __('اتركه فارغاً إذا كانت المنحة مجانية بالكامل. هذا هو السعر الذي يظهر للدعم الفني بصفحة تفاصيل المنحة.') }}</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        
                        <div class="word-editor-card space-y-2">
                            <label class="text-xs font-black text-slate-700 flex items-center gap-2">
                                <span class="p-1.5 bg-gold-100 text-gold-500 rounded-lg text-xs">📝</span> {{ __('الوصف العام والمقدمة للمنحة') }}
                            </label>
                            <input type="hidden" name="description" id="description_input">
                            <div class="editor-container"><div id="description_editor" class="quill-editor"></div></div>
                        </div>

                        <div class="word-editor-card space-y-2">
                            <label class="text-xs font-black text-slate-700 flex items-center gap-2">
                                <span class="p-1.5 bg-sky-50 text-sky-500 rounded-lg text-xs">📖</span> {{ __('نظرة عامة عن التمويل والفرصة') }}
                            </label>
                            <input type="hidden" name="overview" id="overview_input">
                            <div class="editor-container"><div id="overview_editor" class="quill-editor"></div></div>
                        </div>

                        <div class="word-editor-card space-y-2">
                            <label class="text-xs font-black text-slate-700 flex items-center gap-2">
                                <span class="p-1.5 bg-emerald-50 text-emerald-500 rounded-lg text-xs">✅</span> {{ __('شروط الأهلية ومعايير القبول') }}
                            </label>
                            <input type="hidden" name="conditions" id="conditions_input">
                            <div class="editor-container"><div id="conditions_editor" class="quill-editor"></div></div>
                        </div>

                        <div class="word-editor-card space-y-2">
                            <label class="text-xs font-black text-slate-700 flex items-center gap-2">
                                <span class="p-1.5 bg-amber-50 text-amber-500 rounded-lg text-xs">📄</span> {{ __('الوثائق والمستندات المطلوبة للتقديم') }}
                            </label>
                            <input type="hidden" name="documents" id="documents_input">
                            <div class="editor-container"><div id="documents_editor" class="quill-editor"></div></div>
                        </div>

                        <div class="word-editor-card space-y-2">
                            <label class="text-xs font-black text-slate-700 flex items-center gap-2">
                                <span class="p-1.5 bg-rose-50 text-rose-500 rounded-lg text-xs">⭐</span> {{ __('المزايا والفوائد المالية التي توفرها المنحة') }}
                            </label>
                            <input type="hidden" name="features" id="features_input">
                            <div class="editor-container"><div id="features_editor" class="quill-editor"></div></div>
                        </div>

                        @if(auth()->user()->isSuperAdmin() || in_array('scholarships-process', auth()->user()->permissions ?? []))
<div class="word-editor-card space-y-2">
                            <label class="text-xs font-black text-slate-700 flex items-center gap-2">
                                <span class="p-1.5 bg-emerald-50 text-emerald-500 rounded-lg text-xs">🧭</span> {{ __('آلية التقديم على المنحة خطوة بخطوة') }}
                            </label>
                            <input type="hidden" name="application_process" id="application_process_input">
                            <div class="editor-container"><div id="application_process_editor" class="quill-editor"></div></div>
                        </div>
@endif
                    </div>
                </div>

                <div class="lg:col-span-4 p-8 space-y-8 bg-slate-50/40">
                    
                    <div class="p-6 bg-slate-900 rounded-[2rem] shadow-xl text-white space-y-4">
                        <div class="flex items-center gap-2 text-xs font-black text-gold-300 uppercase tracking-widest">
                            {{ __('⚡ لوحة التحكم بالمنحة') }}
                        </div>
                        <p class="text-xs text-slate-400 font-bold">{{ __('تأكد من مراجعة وتوليد الحقول والأقسام قبل الضغط على نشر وتعميم المنحة في الموقع.') }}</p>
                        <button type="submit" class="w-full bg-gold-500 text-white font-black py-4 rounded-2xl text-xs hover:bg-gold-400 transition-all shadow-lg shadow-gold-500/20">
                            {{ __('🚀 نشر المنحة بالموقع الآن') }}
                        </button>
                    </div>

                    <div class="bg-white rounded-[1.5rem] border border-slate-100 p-6 shadow-sm space-y-5">
                        <h4 class="text-xs font-black text-slate-700 flex items-center gap-2">{{ __('🖼️ صور وبوستر المنحة') }}</h4>
                        
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">{{ __('الصورة الرئيسية (بوستر المنحة - للابتوب)') }}</label>
                            <input type="file" id="main_image_input" name="main_image" accept="image/*" class="w-full text-xs font-bold text-slate-500 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                            <p class="text-[9px] text-slate-400">{{ __('أي صيغة صورة قياسية (JPG, PNG, WebP...) - بتظهر كاملة بدون أي قص مهما كانت أبعادها. لو كبيرة الحجم رح تُصغّر تلقائياً بدون أي تأثير على شكلها') }}</p>
                            <input type="url" name="main_image_url" placeholder="{{ __('أو الصق رابط صورة مباشر (https://...)') }}" dir="ltr"
                                   class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-2 text-xs font-bold text-slate-700 focus:border-gold-300 outline-none transition">
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-50">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">{{ __('صورة مخصصة للجوال (اختياري)') }}</label>
                            <input type="file" id="main_image_mobile_input" name="main_image_mobile" accept="image/*" class="w-full text-xs font-bold text-slate-500 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                            <p class="text-[9px] text-slate-400">{{ __('تظهر كاملة بدون قص على الجوال - لو ما رفعت شي هون، بتنعرض صورة اللابتوب كاملة بدون قص على الجوال أيضاً') }}</p>
                            <input type="url" name="main_image_mobile_url" placeholder="{{ __('أو الصق رابط صورة مباشر (https://...)') }}" dir="ltr"
                                   class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-2 text-xs font-bold text-slate-700 focus:border-gold-300 outline-none transition">
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-50">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">{{ __('شعار الجامعة أو الجهة المانحة') }}</label>
                            <input type="file" id="logo_image_input" name="logo_image" accept="image/*" class="w-full text-xs font-bold text-slate-500 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                            <input type="url" name="logo_image_url" placeholder="{{ __('أو الصق رابط صورة مباشر (https://...)') }}" dir="ltr"
                                   class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-2 text-xs font-bold text-slate-700 focus:border-gold-300 outline-none transition">
                        </div>
                        <p class="text-[10px] text-slate-400">{{ __('رفع ملف له الأولوية على الرابط لو وُجد الاثنين معاً') }}</p>

                        <div class="pt-2 border-t border-slate-50">
                            <h4 class="text-[11px] font-black text-navy-600 mb-1">{{ __('🇬🇧 غلاف مخصص للواجهة الإنجليزية (اختياري)') }}</h4>
                            <p class="text-[9px] text-slate-400 mb-3">{{ __('لو تُرك فارغاً، بتظهر نفس صورة الغلاف العربي تلقائياً بالواجهة الإنجليزية.') }}</p>
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">{{ __('غلاف اللابتوب - إنجليزي') }}</label>
                                <input type="file" id="main_image_en_input" name="main_image_en" accept="image/*" class="w-full text-xs font-bold text-slate-500 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                            </div>
                            <div class="space-y-2 pt-2">
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">{{ __('غلاف الجوال - إنجليزي (اختياري)') }}</label>
                                <input type="file" id="main_image_mobile_en_input" name="main_image_mobile_en" accept="image/*" class="w-full text-xs font-bold text-slate-500 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[1.5rem] border border-slate-100 p-6 shadow-sm space-y-4">
                        <h4 class="text-xs font-black text-slate-700 flex items-center gap-2">{{ __('🏷️ التخصصات المتاحة (فلاتر Tags)') }}</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach(['هندسة', 'طب', 'تقنية', 'إدارة', 'علوم', 'فن'] as $tag)
                            <label class="group cursor-pointer">
                                <input type="checkbox" name="tags[]" value="{{ $tag }}" class="hidden peer">
                                <span class="px-4 py-2 bg-slate-50 text-slate-500 rounded-xl text-[10px] font-black peer-checked:bg-gold-600 peer-checked:text-white transition-all border border-slate-100 inline-block">
                                    {{ $tag }}
                                </span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="bg-white rounded-[1.5rem] border border-slate-100 p-6 shadow-sm space-y-4">
                        <h4 class="text-xs font-black text-slate-700 flex items-center gap-2">{{ __('💰 فلاتر التغطية والتمويل (Coverage)') }}</h4>
                        <div class="space-y-3">
                            @foreach(['تمويل كامل', 'إعفاء من الرسوم', 'راتب شهري', 'تأمين صحي', 'تذاكر طيران', 'سكن جامعي'] as $coverage)
                            <label class="flex items-center gap-3 group cursor-pointer">
                                <input type="checkbox" name="coverage[]" value="{{ $coverage }}" class="w-5 h-5 rounded-lg border-slate-200 text-gold-600 focus:ring-gold-500 transition-all">
                                <span class="text-xs font-bold text-slate-600 group-hover:text-slate-800 transition-colors">{{ $coverage }}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>
        </form>
    </div>
    @endif
</div>

<style>
    /* تنسيقات مخصصة ومحسنة لمحرر الـ Quill ليظهر بمظهر الـ Word والاحترافي */
    .word-editor-card { display: flex; flex-direction: column; }
    .word-editor-card .editor-container { position: relative; width: 100%; }
    .word-editor-card .ql-toolbar.ql-snow { border: 1px solid rgba(15, 23, 42, 0.06) !important; background: #f8fafc !important; border-top-left-radius: 0.75rem !important; border-top-right-radius: 0.75rem !important; padding: 10px !important; }
    .word-editor-card .ql-container.ql-snow { border: 1px solid rgba(15, 23, 42, 0.06) !important; border-top: none !important; border-bottom-left-radius: 0.75rem !important; border-bottom-right-radius: 0.75rem !important; min-height: 180px; max-height: 400px; overflow-y: auto; background: #ffffff; }
    .word-editor-card .ql-editor { direction: rtl; text-align: right; font-size: 0.9rem; font-weight: 600; line-height: 1.7; color: #334155; padding: 16px !important; }
    .word-editor-card .ql-editor.ql-blank::before { left: auto !important; right: 16px !important; text-align: right; direction: rtl; color: #cbd5e1; font-style: normal; }
    .word-editor-card .ql-editor img { max-width: 100%; height: auto; border-radius: 0.5rem; }
</style>

@if($canEditScholarships)
<script>
const editors = {};

function initAllEditors() {
    const fields = ['description', 'overview', 'conditions', 'documents', 'features', 'application_process'];
    fields.forEach(field => {
        const container = document.getElementById(field + '_editor');
        const input = document.getElementById(field + '_input');
        if (!container || !input || editors[field]) return;
        editors[field] = OrbitRichText.create(container, input, {
            placeholder: 'أدخل تفاصيل الحقل...',
            imageHandler: () => uploadEditorImage(field)
        });
    });
}
// رفع صورة من داخل المحرر وإدراجها عند موضع المؤشر بالضبط (تحكم كامل بمكان الصورة)
function uploadEditorImage(field) {
    const editor = editors[field];
    const range = editor.getSelection(true) || { index: editor.getLength() - 1, length: 0 };
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = async () => {
        const file = input.files[0];
        if (!file) return;


        if (/\.(heic|heif)$/i.test(file.name) || /^image\/hei[cf]/i.test(file.type || '')) {
            alert('صيغة HEIC/HEIF غير مدعومة. حوّل الصورة إلى JPEG أو PNG ثم أعد رفعها.');
            return;
        }
        const formData = new FormData();
        formData.append('image', file);

        try {
            const response = await fetch("{{ route('admin.scholarships.rich-text.upload-image') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') },
                body: formData
            });
            const data = await response.json();
            if (response.ok && data.url) {
                editor.insertEmbed(range.index, 'image', data.url, 'user');
                editor.setSelection(range.index + 1);
                OrbitRichText.sync(editor, document.getElementById(field + '_input'));
            } else {
                alert(data.message || 'تعذّر رفع الصورة، الرجاء المحاولة مجدداً.');
            }
        } catch (error) {
            console.error('Image upload error:', error);
            alert('حدث خطأ أثناء رفع الصورة، تحقق من الاتصال بالشبكة.');
        }
    };
    input.click();
}

function setQuillHtml(field, html) {
    if (editors[field]) {
        OrbitRichText.setHtml(editors[field], document.getElementById(field + '_input'), html);
    }
}

async function generateAllSections() {
    const title = document.getElementById('title_ar').value.trim();
    const university = document.getElementById('university').value.trim();
    const country = document.getElementById('country').value.trim();
    const checkedCategory = document.querySelector('.category-checkbox:checked');
    const category = checkedCategory ? checkedCategory.value : 'Bachelor';

    if (!title || !university || !country) {
        alert('من فضلك املأ حقول العنوان (بالعربية)، الجامعة، والدولة أولاً لتوليد البيانات ذكياً.');
        return;
    }

    const aiBtn = document.getElementById('aiGenerateBtn');
    const aiText = document.getElementById('aiText');
    
    aiBtn.disabled = true;
    aiBtn.classList.add('opacity-60', 'cursor-not-allowed');
    aiText.innerText = 'جاري التوليد ذكياً...';

    try {
        const response = await fetch("{{ route('admin.scholarships.generate-sections') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                title_ar: title,
                university: university,
                country: country,
                category: category
            })
        });

        const data = await response.json();

        if (response.ok && data.success) {
            // تم التعديل هنا ليقرأ من كائن data.data مباشرة والمُرسل من الكنترولر المعدل
            setQuillHtml('description', data.data.description || '');
            setQuillHtml('overview', data.data.overview || '');
            setQuillHtml('conditions', data.data.conditions || '');
            setQuillHtml('documents', data.data.documents || '');
            setQuillHtml('features', data.data.features || '');
            setQuillHtml('application_process', data.data.application_process || '');

            aiText.innerText = '✅ تم توليد الأقسام!';
            setTimeout(() => {
                aiText.innerText = 'توليد الأقسام ذكياً';
            }, 3000);
        } else {
            alert(data.error || 'حدث خطأ غير متوقع أثناء توليد الأقسام.');
            aiText.innerText = 'توليد الأقسام ذكياً';
        }
    } catch (error) {
        console.error('AI Error:', error);
        alert('حدث خطأ في الاتصال بالخادم، تأكد من وجود الـ CSRF Token وحالة الشبكة.');
        aiText.innerText = 'توليد الأقسام ذكياً';
    } finally {
        aiBtn.disabled = false;
        aiBtn.classList.remove('opacity-60', 'cursor-not-allowed');
    }
}

async function autofillFromRawText() {
    const rawText = document.getElementById('raw_text_input').value.trim();
    if (!rawText) {
        alert('الصق نص المنحة الخام أولاً.');
        return;
    }

    const btn = document.getElementById('autofillBtn');
    const label = document.getElementById('autofillText');

    btn.disabled = true;
    btn.classList.add('opacity-60', 'cursor-not-allowed');
    label.innerText = 'جاري القراءة والتحليل...';

    try {
        const response = await fetch("{{ route('admin.scholarships.ai-autofill-text') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ raw_text: rawText })
        });

        const result = await response.json();

        if (response.ok && result.success) {
            applyAutofillData(result.data);
            label.innerText = '✅ تم تعبئة الحقول!';
            setTimeout(() => { label.innerText = 'تعبئة كل الحقول تلقائياً'; }, 3000);
        } else {
            alert(result.error || 'حدث خطأ غير متوقع أثناء التحليل.');
            label.innerText = 'تعبئة كل الحقول تلقائياً';
        }
    } catch (error) {
        console.error('AI Autofill Error:', error);
        alert('حدث خطأ في الاتصال بالخادم، تأكد من الاتصال بالشبكة.');
        label.innerText = 'تعبئة كل الحقول تلقائياً';
    } finally {
        btn.disabled = false;
        btn.classList.remove('opacity-60', 'cursor-not-allowed');
    }
}

function applyAutofillData(data) {
    const simpleFields = ['title_ar', 'title_en', 'country', 'university', 'financial_value',
        'applicants_count', 'min_gpa', 'recommended_tags', 'application_url', 'apply_via_us_link'];

    simpleFields.forEach(name => {
        const value = data[name];
        if (value === null || value === undefined || value === '') return;
        const el = document.querySelector(`[name="${name}"]`);
        if (el) el.value = value;
    });

    if (data.deadline) {
        const deadlineEl = document.querySelector('[name="deadline"]');
        if (deadlineEl) deadlineEl.value = data.deadline;
    }

    // لا نلمس فلتر التصنيف لو الذكاء الاصطناعي ما لقاش أي مرحلة صريحة بالنص،
    // حتى يضل "بكالوريوس" الافتراضي محدد وما يوصلش الفورم بصفر تصنيفات (مطلوب حقل إلزامي).
    setCheckboxGroup('categories[]', data.categories || [], true);
    setCheckboxGroup('coverage[]', data.coverage || []);
    setCheckboxGroup('tags[]', data.tags || []);

    ['description', 'overview', 'conditions', 'documents', 'features', 'application_process'].forEach(field => {
        if (data[field]) setQuillHtml(field, data[field]);
    });
}

function setCheckboxGroup(name, values, keepDefaultIfEmpty = false) {
    if (keepDefaultIfEmpty && (!values || values.length === 0)) return;
    document.querySelectorAll(`input[name="${name}"]`).forEach(cb => {
        cb.checked = values.includes(cb.value);
    });
}

document.addEventListener("DOMContentLoaded", () => {
    initAllEditors();
});

// نتحقق أولاً هل الصورة بصيغة HEIC/HEIF (صيغة كاميرا آيفون الافتراضية) لأن
// المتصفح ما بيقدر يعرضها بعنصر Image ولا PHP بيتحقق منها بالسيرفر، فكانت
// ترفض دايماً بدون أي رسالة واضحة للأدمن - نوقفها بدري برسالة مفهومة.
function isUnsupportedHeicFile(file) {
    return /\.(heic|heif)$/i.test(file.name) || /^image\/hei[cf]/i.test(file.type || '');
}

// نصغّر الصورة فقط لو كانت أكبر من الحد الأقصى، وبدون أي قص أبداً - نحافظ
// دائماً على أبعادها ونسبتها الأصلية بالكامل بدل فرض نسبة عرض معينة وقص الباقي
// (صفحات العرض بالموقع صارت تعرض أي نسبة أبعاد كاملة تلقائياً).
function setupCoverImageResize(inputId, maxW, maxH) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('change', function () {
        const file = input.files[0];
        if (!file) return;

        if (isUnsupportedHeicFile(file)) {
            alert('صيغة HEIC (صيغة صور آيفون الافتراضية) غير مدعومة بالمتصفح. من فضلك حوّل الصورة إلى JPEG أو PNG أولاً (من إعدادات الكاميرا اختر "الأكثر توافقاً"، أو من خيار المشاركة اختر تحويلها لـ JPEG)، ثم أعد رفعها.');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            const img = new Image();
            img.onload = function () {
                if (img.width <= maxW && img.height <= maxH) {
                    return; // الصورة أصلاً بحجم مناسب، نتركها كما هي بدون أي تعديل
                }
                const scale = Math.min(maxW / img.width, maxH / img.height);
                const targetW = Math.round(img.width * scale);
                const targetH = Math.round(img.height * scale);
                const canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;
                canvas.getContext('2d').drawImage(img, 0, 0, targetW, targetH);
                canvas.toBlob(function (blob) {
                    if (!blob) return;
                    const resized = new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
                    const dt = new DataTransfer();
                    dt.items.add(resized);
                    input.files = dt.files;
                }, 'image/jpeg', 0.9);
            };
            img.onerror = function () {
                alert('تعذّر على المتصفح قراءة هذه الصورة. جرّب صيغة أخرى مثل JPEG أو PNG أو WebP.');
                input.value = '';
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}
setupCoverImageResize('main_image_input', 1920, 1920);
setupCoverImageResize('main_image_mobile_input', 1920, 1920);
setupCoverImageResize('logo_image_input', 1000, 1000);
setupCoverImageResize('main_image_en_input', 1920, 1920);
setupCoverImageResize('main_image_mobile_en_input', 1920, 1920);
</script>
@endif
@endsection