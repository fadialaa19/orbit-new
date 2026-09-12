@extends('layouts.app')

@section('title', __('المنح الدراسية - Orbit'))
@section('meta_description', __('استكشف آلاف المنح الدراسية حول العالم وابحث عن الفرصة الأنسب لتخصصك ودولتك.'))

@section('content')
{{-- ========================= HERO + SEARCH ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 pt-20 sm:pt-24 pb-16 px-6">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[26rem] w-[26rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto text-center" data-aos="fade-up">
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
            {{ __('اكتشف منحك') }}
            <span class="grad-text">{{ __('المثالية') }}</span>
        </h1>
        <p class="mt-6 text-base sm:text-lg leading-8 text-slate-500 dark:text-navy-300 max-w-2xl mx-auto">
            {{ __('ابحث بين') }} {{ $activeCount }}+ {{ __('منحة دراسية حول العالم باستخدام فلتر البحث المتقدم المدعوم بالذكاء الاصطناعي.') }}
        </p>

        <div class="flex flex-wrap justify-center gap-x-10 gap-y-4 mt-10">
            @foreach([
                ['+' . $activeCount, __('منحة متاحة')],
                ['120+', __('دولة')],
                ['95%', __('متوسط مطابقة')],
                ['100%', __('مجاني التسجيل')],
            ] as $index => $stat)
            <div data-aos="zoom-in" data-aos-delay="{{ $index * 100 }}" class="text-center">
                <div class="text-2xl sm:text-3xl font-black grad-text">{{ $stat[0] }}</div>
                <div class="text-xs font-bold text-slate-500 dark:text-navy-300 mt-1">{{ $stat[1] }}</div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Search Bar --}}
    <div data-aos="zoom-in" class="relative max-w-4xl mx-auto mt-12 bg-white/80 dark:bg-navy-900/80 backdrop-blur-xl border border-white/70 dark:border-navy-700/70 rounded-3xl shadow-[0_20px_60px_-20px_rgba(15,23,42,.25)] p-5 sm:p-6">
        <form method="GET" action="{{ route('guest.scholarships') }}">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 items-end">
                <div class="relative lg:col-span-1">
                    <svg class="w-5 h-5 text-slate-400 absolute right-4 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="{{ __('ابحث عن منحة، جامعة، تخصص...') }}" class="w-full pl-4 pr-11 py-3.5 rounded-2xl bg-slate-50 dark:bg-navy-800 border-2 border-transparent focus:border-orange-400 text-right font-bold text-slate-900 dark:text-navy-100 focus:outline-none focus:bg-white dark:focus:bg-navy-900 transition-all">
                </div>
                <select name="category" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-navy-800 border-2 border-transparent focus:border-orange-400 font-bold text-right text-slate-900 dark:text-navy-100 focus:outline-none">
                    <option value="">{{ __('جميع المستويات') }}</option>
                    <option value="Bachelor" {{ ($category ?? '') == 'Bachelor' ? 'selected' : '' }}>{{ __('بكالوريوس') }}</option>
                    <option value="Master" {{ ($category ?? '') == 'Master' ? 'selected' : '' }}>{{ __('ماجستير') }}</option>
                    <option value="PhD" {{ ($category ?? '') == 'PhD' ? 'selected' : '' }}>{{ __('دكتوراه') }}</option>
                    <option value="Short Course" {{ ($category ?? '') == 'Short Course' ? 'selected' : '' }}>{{ __('كورس قصير') }}</option>
                </select>
                <div class="grid grid-cols-2 gap-3 lg:col-span-1">
                    <button type="submit" class="btn-pulse bg-orange-500 hover:bg-orange-600 text-white py-3.5 px-5 rounded-2xl font-black shadow-lg transition-all">{{ __('بحث') }}</button>
                    <a href="{{ route('register') }}" class="border-2 border-orange-500 text-orange-600 hover:bg-orange-500 hover:text-white py-3.5 px-5 rounded-2xl font-black transition-all text-center flex items-center justify-center">{{ __('ابدأ مجاناً') }}</a>
                </div>
            </div>
        </form>
    </div>
</section>

{{-- ========================= SCHOLARSHIPS LIST ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-8 bg-slate-50/70 dark:bg-navy-900 pt-16">
    <div class="max-w-7xl mx-auto space-y-5">
        @forelse($scholarships as $scholarship)
        @php
            $coverageList = $scholarship->localizedList('coverage');
            $fundingType = $scholarship->is_fully_funded ? __('ممولة كاملة') : __('جزئياً ممولة');
            $coverageDisplay = !empty($coverageList) ? $coverageList[0] : __('ممولة');
            $countryCode = strtoupper(mb_substr($scholarship->country, 0, 2));
        @endphp
        <div class="group bg-white dark:bg-navy-800 rounded-3xl shadow-sm hover:shadow-xl border border-slate-100 dark:border-navy-700 hover:border-orange-100 transition-all duration-300 overflow-hidden relative" data-aos="fade-up" data-aos-delay="{{ $loop->index * 80 }}">
            {{-- رابط يغطي الكارد بالكامل حتى الضغط بأي مكان ينقل لصفحة تفاصيل المنحة --}}
            <a href="{{ route('guest.scholarships.show', $scholarship->id) }}" class="absolute inset-0 z-10" aria-label="{{ $scholarship->localized('title_ar') }}"></a>

            @if($scholarship->localized_main_image)
                <div class="w-full aspect-[2/1] md:aspect-[5/1] overflow-hidden relative bg-gradient-to-br from-slate-100 to-slate-50">
                    @if($scholarship->localized_main_image_mobile)
                        <img src="{{ $scholarship->localized_main_image_mobile }}" alt="" loading="lazy" class="md:hidden absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-70" aria-hidden="true">
                        <img src="{{ $scholarship->localized_main_image_mobile }}" alt="" loading="lazy" class="md:hidden absolute inset-0 w-full h-full object-contain">
                    @else
                        <img src="{{ $scholarship->localized_main_image }}" alt="" loading="lazy" class="md:hidden absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-70" aria-hidden="true">
                        <img src="{{ $scholarship->localized_main_image }}" alt="" loading="lazy" class="md:hidden absolute inset-0 w-full h-full object-contain">
                    @endif
                    <img src="{{ $scholarship->localized_main_image }}" alt="" loading="lazy" class="hidden md:block absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-70" aria-hidden="true">
                    <img src="{{ $scholarship->localized_main_image }}" alt="" loading="lazy" class="hidden md:block absolute inset-0 w-full h-full object-contain">
                </div>
            @endif

            <div class="p-7">
                <div class="flex flex-col md:flex-row gap-7 items-center">

                    {{-- University Logo --}}
                    <div class="w-20 h-20 md:w-24 md:h-24 flex-shrink-0 bg-orange-50 dark:bg-orange-500/10 rounded-2xl flex items-center justify-center relative z-10 pointer-events-none border-4 border-white dark:border-navy-900 overflow-hidden {{ $scholarship->localized_main_image ? 'shadow-lg' : '' }}">
                        @if($scholarship->logo_image)
                            <img src="{{ $scholarship->logo_image }}" alt="{{ $scholarship->localized('title_ar') }}" loading="lazy" class="w-full h-full object-contain p-2">
                        @else
                            <span class="text-2xl font-black text-orange-500">{{ $countryCode }}</span>
                        @endif
                    </div>

                    {{-- Content --}}
                    <div class="flex-1 min-w-0 text-center md:text-right">
                        <div class="flex items-center justify-center md:justify-start gap-2 mb-2">
                            <span class="shrink-0 bg-slate-100 dark:bg-navy-900 text-slate-600 dark:text-navy-200 px-2 py-1 rounded text-[10px] font-black">🌍 {{ $scholarship->localized('country') }}</span>
                            <h3 class="text-xl font-black text-slate-900 dark:text-navy-100 break-words">{{ $scholarship->localized('title_ar') }}</h3>
                        </div>
                        <p class="text-sm text-slate-400 dark:text-navy-300 font-bold mb-4">{{ $scholarship->localized('university') }}</p>

                        <div class="flex flex-wrap justify-center md:justify-start gap-2.5">
                            <span class="bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 px-3 py-1.5 rounded-xl text-xs font-black">💰 {{ $coverageDisplay }}</span>
                            <span class="bg-orange-50 dark:bg-orange-500/15 text-orange-600 dark:text-orange-300 px-3 py-1.5 rounded-xl text-xs font-black">🎓 {{ $scholarship->category_label }}</span>
                            <span class="bg-slate-50 dark:bg-navy-900 text-slate-500 dark:text-navy-300 px-3 py-1.5 rounded-xl text-xs font-black">📅 {{ $scholarship->formatted_deadline }}</span>
                        </div>
                    </div>

                    {{-- CTAs --}}
                    <div class="relative z-20 flex flex-col gap-3 w-full md:w-auto items-center md:items-end shrink-0">
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl font-black text-xs shadow-md
                            {{ $scholarship->is_fully_funded ? 'bg-orange-500 text-white' : 'bg-emerald-500 text-white' }}">
                            {{ $scholarship->is_fully_funded ? '🌟 ' : '⭐ ' }}{{ $fundingType }}
                        </div>
                        <div class="flex gap-2 w-full md:w-auto">
                            <a href="{{ route('guest.scholarships.show', $scholarship->id) }}" class="bg-orange-500 hover:bg-orange-600 text-white px-8 py-3 rounded-2xl font-bold shadow-lg transition text-center block w-full md:w-auto">
                                {{ __('عرض التفاصيل') }}
                            </a>
                            <a href="{{ route('login') }}" class="bg-slate-50 dark:bg-navy-900 hover:bg-red-50 hover:text-red-500 text-slate-400 dark:text-navy-300 p-3 rounded-xl transition flex items-center justify-center shrink-0" title="{{ __('حفظ') }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-20 bg-white dark:bg-navy-800 rounded-3xl border border-slate-100 dark:border-navy-700">
            <div class="text-6xl mb-6">🔍</div>
            <h3 class="text-2xl font-black text-slate-800 dark:text-navy-100 mb-4">{{ __('لا توجد منح متاحة') }}</h3>
            <p class="text-slate-500 dark:text-navy-300 font-bold">{{ __('حاول تعديل معايير البحث أو عد لاحقاً') }}</p>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($scholarships->hasPages())
    <div class="max-w-7xl mx-auto mt-10 flex justify-center">
        {{ $scholarships->links() }}
    </div>
    @endif
</section>

{{-- ========================= CTA ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 py-24">
    <div data-aos="zoom-in-up" class="max-w-6xl mx-auto rounded-[2.5rem] bg-gradient-to-l from-slate-950 via-slate-900 to-orange-950 px-7 sm:px-12 py-14 sm:py-16 text-center text-white relative overflow-hidden shadow-2xl">
        <div class="relative z-10 max-w-2xl mx-auto">
            <span class="inline-block bg-white/10 border border-white/10 px-4 py-2 rounded-full text-sm font-bold mb-5">{{ __('وجدت منحتك؟') }}</span>
            <h2 class="text-3xl sm:text-5xl font-black leading-tight mb-5">{{ __('وجدت منحتك؟') }}</h2>
            <p class="text-white/70 text-base sm:text-lg leading-8 mb-9">{{ __('سجل مجاناً لمتابعة التقديم واحصل على تحليل مخصص لملفك الشخصي.') }}</p>
            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-3 bg-orange-500 hover:bg-orange-400 text-white font-black px-10 py-4 rounded-2xl shadow-xl transition-all hover:scale-105">
                {{ __('ابدأ مجاناً') }}
                <span>←</span>
            </a>
        </div>
        <div class="absolute -top-32 -left-32 w-72 h-72 rounded-full bg-orange-500/20 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 w-96 h-96 rounded-full bg-orange-400/10 blur-3xl"></div>
    </div>
</section>
@endsection
