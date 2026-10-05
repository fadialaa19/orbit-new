@extends('layouts.admin')

@section('title', __('تفاصيل المنحة'))
@section('breadcrumb', __('المنح الدراسية > عرض التفاصيل'))

@section('content')

<style>.prose img { max-width: 100%; height: auto; border-radius: 0.75rem; margin: 0.5rem 0; }</style>

@php
    $canEditScholarships = auth()->user()->role === 'super_admin' || in_array('scholarships', auth()->user()->permissions ?? []);
    $currentCoverage = is_array($scholarship->coverage) ? $scholarship->coverage : (json_decode($scholarship->coverage ?? '[]', true) ?? []);
    $isClosed = ($scholarship->status ?? 'active') !== 'active';
    $daysLeft = $scholarship->deadline ? now()->startOfDay()->diffInDays($scholarship->deadline, false) : null;

    $summaryText = $scholarship->title_ar . ' - ' . $scholarship->university
        . "\n" . ($scholarship->apply_via_us_link
            ? 'سعر التقديم من خلالنا: ' . ($scholarship->price ? number_format((float) $scholarship->price, 0) . ' ₪' : 'مجاني')
            : 'لا نقدّم خدمة التقديم من خلالنا لهذه المنحة - التقديم مباشرة عبر الجامعة')
        . "\n" . 'الموعد النهائي: ' . $scholarship->deadline
        . "\n" . route('guest.scholarships.show', $scholarship);
@endphp

<div class="max-w-6xl mx-auto space-y-6" x-data="{ copied: false, copiedSummary: false, open: 'overview' }">

    <div class="flex items-center justify-between gap-4">
        <a href="{{ route('admin.scholarships.index') }}" class="inline-flex items-center gap-2 text-xs font-black text-slate-400 hover:text-slate-600 transition-colors">
            <span>→</span> {{ __('رجوع لقائمة المنح') }}
        </a>
        <div class="flex items-center gap-2">
            <button type="button" @click="navigator.clipboard.writeText(@js($summaryText)); copiedSummary = true; setTimeout(() => copiedSummary = false, 1800)"
                class="px-4 py-2.5 bg-navy-50 hover:bg-navy-100 text-navy-700 rounded-xl border border-navy-100 text-xs font-black transition-all flex items-center gap-2">
                <span x-show="!copiedSummary">{{ __('📋 نسخ ملخص جاهز للطالب') }}</span>
                <span x-show="copiedSummary" x-cloak class="text-emerald-600">{{ __('✅ تم النسخ') }}</span>
            </button>
            <button type="button" @click="navigator.clipboard.writeText('{{ route('guest.scholarships.show', $scholarship) }}'); copied = true; setTimeout(() => copied = false, 1800)"
                class="px-4 py-2.5 bg-slate-50 hover:bg-slate-100 text-slate-600 rounded-xl border border-slate-100 text-xs font-black transition-all flex items-center gap-2">
                <span x-show="!copied">{{ __('🔗 نسخ رابط الصفحة') }}</span>
                <span x-show="copied" x-cloak class="text-emerald-600">{{ __('✅ تم النسخ') }}</span>
            </button>
            @if($canEditScholarships)
            <a href="{{ route('admin.scholarships.edit', $scholarship) }}" class="px-4 py-2.5 bg-gold-500 hover:bg-gold-400 text-white rounded-xl text-xs font-black transition-all">{{ __('✏️ تعديل المنحة') }}</a>
            @endif
        </div>
    </div>

    {{-- بطاقة الرأس --}}
    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-50 p-8">
        <div class="flex flex-col sm:flex-row items-start gap-6">
            @if($scholarship->logo_image)
                <img src="{{ $scholarship->logo_image }}" class="w-20 h-20 rounded-2xl object-contain border bg-white p-2 shrink-0">
            @else
                <div class="w-20 h-20 rounded-2xl bg-gold-100 text-gold-500 font-black flex items-center justify-center text-3xl shrink-0">🎓</div>
            @endif
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    @if($isClosed)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-600 border border-rose-100">{{ __('● مغلقة') }}</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">{{ __('● نشطة') }}</span>
                    @endif
                    @foreach($scholarship->categories_list as $cat)
                        <span class="px-2.5 py-1 bg-slate-100 rounded-lg text-[10px] font-black text-slate-600">{{ \App\Models\Scholarship::categoryLabelFor($cat) }}</span>
                    @endforeach
                    @if($scholarship->is_fully_funded)
                        <span class="px-2.5 py-1 bg-gold-50 text-gold-600 border border-gold-100 rounded-lg text-[10px] font-black">{{ __('ممولة بالكامل') }}</span>
                    @endif
                </div>
                <h1 class="text-xl font-black text-slate-800">{{ $scholarship->title_ar }}</h1>
                <p class="text-xs font-bold text-slate-400 mt-1" dir="ltr">{{ $scholarship->title_en }}</p>
                <p class="text-sm font-bold text-slate-500 mt-2">🏛️ {{ $scholarship->university }} — 🌍 {{ $scholarship->country }}</p>
            </div>
        </div>
    </div>

    {{-- بطاقة السعر - أهم معلومة للدعم الفني --}}
    <div class="bg-slate-900 rounded-[2rem] shadow-xl p-8">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                @if($scholarship->apply_via_us_link)
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ __('سعر التقديم من خلالنا') }}</p>
                    @if($scholarship->price)
                        <p class="text-3xl font-black text-gold-400">{{ number_format((float) $scholarship->price, 0) }} ₪</p>
                    @else
                        <p class="text-2xl font-black text-emerald-400">{{ __('مجاني بالكامل') }}</p>
                    @endif
                @else
                    <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ __('التقديم من خلالنا') }}</p>
                    <p class="text-lg font-black text-rose-400">{{ __('لا نقدّم خدمة التقديم عن طريقنا لهذه المنحة') }}</p>
                    <p class="text-[11px] font-bold text-slate-400 mt-1">{{ __('الطالب يقدّم مباشرة عبر رابط الجامعة الرسمي') }}</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($scholarship->apply_via_us_link)
                    <a href="{{ $scholarship->apply_via_us_link }}" target="_blank" class="px-4 py-2.5 bg-gold-500 hover:bg-gold-400 text-white rounded-xl text-xs font-black transition-all">{{ __('التقديم من خلالنا (واتساب) ↗') }}</a>
                @endif
                @if($scholarship->application_url)
                    <a href="{{ $scholarship->application_url }}" target="_blank" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-black transition-all">{{ __('رابط التقديم المباشر (مجاني) ↗') }}</a>
                @endif
            </div>
        </div>
    </div>

    {{-- الحقائق السريعة --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-50 shadow-sm p-5">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ __('القيمة المالية') }}</p>
            <p class="text-sm font-black text-gold-600">{{ $scholarship->financial_value ?? 'غير محدد' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-50 shadow-sm p-5">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ __('الموعد النهائي') }}</p>
            <p class="text-sm font-black text-slate-700">{{ $scholarship->deadline }}</p>
            @if($daysLeft !== null)
                <p class="text-[10px] font-bold {{ $daysLeft < 0 ? 'text-rose-500' : ($daysLeft <= 7 ? 'text-amber-500' : 'text-slate-400') }} mt-0.5">
                    {{ $daysLeft < 0 ? 'انتهى الموعد' : 'متبقي ' . $daysLeft . ' يوم' }}
                </p>
            @endif
        </div>
        <div class="bg-white rounded-2xl border border-slate-50 shadow-sm p-5">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ __('الحد الأدنى للمعدل') }}</p>
            <p class="text-sm font-black text-slate-700">{{ $scholarship->min_gpa ? $scholarship->min_gpa . '%' : 'غير مشروط' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-50 shadow-sm p-5">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ __('عدد المتقدمين') }}</p>
            <p class="text-sm font-black text-slate-700">{{ $scholarship->applicants_count ?? 0 }}</p>
        </div>
    </div>

    {{-- التغطية المالية --}}
    @if(!empty($currentCoverage))
    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-50 p-6">
        <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">{{ __('التغطية المالية') }}</p>
        <div class="flex flex-wrap gap-2">
            @foreach($currentCoverage as $cov)
                <span class="px-3 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-xl text-xs font-black">✓ {{ $cov }}</span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- أقسام التفاصيل الكاملة (أكورديون مختصر) --}}
    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-50 divide-y divide-slate-50">
        @php
            $sections = [
                'overview' => ['نظرة عامة', $scholarship->overview ?: $scholarship->description],
                'conditions' => ['الشروط', $scholarship->conditions],
                'documents' => ['المستندات المطلوبة', $scholarship->documents],
                'application_process' => ['آلية التقديم', $scholarship->application_process],
                'features' => ['المميزات', $scholarship->features],
            ];
        @endphp
        @foreach($sections as $key => [$label, $content])
        <div>
            <button type="button" @click="open = (open === '{{ $key }}' ? null : '{{ $key }}')" class="w-full flex items-center justify-between p-6 text-right">
                <span class="text-sm font-black text-slate-700">{{ $label }}</span>
                <span class="text-slate-400 transition-transform" :class="open === '{{ $key }}' ? 'rotate-180' : ''">▾</span>
            </button>
            <div x-show="open === '{{ $key }}'" x-transition x-cloak class="px-6 pb-6">
                @if($content)
                    <div class="rich-text-content prose prose-slate max-w-none text-sm text-slate-600 font-medium leading-relaxed">{!! $content !!}</div>
                @else
                    <p class="text-xs font-bold text-slate-300">{{ __('لا يوجد محتوى مضاف لهذا القسم.') }}</p>
                @endif
            </div>
        </div>
        @endforeach
    </div>

</div>

@endsection
