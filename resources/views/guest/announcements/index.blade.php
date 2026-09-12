@extends('layouts.app')

@section('title', __('الإعلانات - Orbit'))
@section('meta_description', __('آخر الأخبار والمواعيد والتنبيهات الرسمية من فريق Orbit.'))

@section('content')
{{-- ========================= HERO ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-20 sm:py-24 px-6">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[26rem] w-[26rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto text-center" data-aos="fade-up">
        <span class="inline-flex items-center gap-2 bg-white/90 dark:bg-navy-900/90 border border-orange-100 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-full text-sm font-black shadow-sm mb-6">
            <span>📢</span>
            {{ __('آخر الأخبار من Orbit') }}
        </span>

        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
            {{ __('الإعلانات') }}
        </h1>

        <p class="mt-6 text-base sm:text-lg leading-8 text-slate-500 dark:text-navy-300 max-w-2xl mx-auto">
            {{ __('آخر الأخبار والمواعيد والتنبيهات الرسمية من فريق Orbit.') }}
        </p>
    </div>
</section>

{{-- ========================= LIST ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24 -mt-6 sm:-mt-10 relative z-10">
    <div class="max-w-3xl mx-auto">
        @if($announcements->isEmpty())
            <div class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-16 text-center shadow-sm">
                <span class="text-6xl block mb-4">📭</span>
                <p class="text-slate-400 dark:text-navy-300 font-bold">{{ __('لا توجد إعلانات حالياً، تابعنا لاحقاً') }}</p>
            </div>
        @else
            @php
                $typeStyles = [
                    'info' => ['grad' => 'from-slate-900 to-slate-800', 'badge' => 'bg-slate-100 dark:bg-navy-700 text-slate-700 dark:text-navy-200', 'label' => __('معلومة')],
                    'warning' => ['grad' => 'from-amber-600 to-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'label' => __('تنبيه')],
                    'urgent' => ['grad' => 'from-rose-700 to-rose-600', 'badge' => 'bg-rose-100 text-rose-700', 'label' => __('عاجل')],
                ];
            @endphp

            <div class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl divide-y divide-slate-100 dark:divide-navy-700 overflow-hidden shadow-sm" data-aos="fade-up">
                @foreach($announcements as $index => $announcement)
                    @php
                        $style = $typeStyles[$announcement->type] ?? $typeStyles['info'];
                        $isNew = $announcement->created_at->gt(now()->subDays(3));
                    @endphp
                    <a href="{{ route('guest.announcements.show', $announcement) }}"
                       class="group flex items-center gap-4 px-5 py-4 md:px-6 md:py-5 hover:bg-orange-50/50 dark:hover:bg-navy-700/40 transition-colors duration-150">
                        {{-- الأيقونة مستقلة عن صورة الغلاف عمداً - صورة كبيرة مقصوصة بمربع
                             صغير كانت تطلع مشوّهة وغير واضحة. --}}
                        <div class="w-11 h-11 rounded-xl overflow-hidden shrink-0 bg-gradient-to-br {{ $style['grad'] }} flex items-center justify-center">
                            <span class="text-base">{{ $announcement->icon }}</span>
                        </div>

                        <span class="flex-1 min-w-0">
                            <span class="flex items-center gap-2 flex-wrap">
                                <span class="font-black text-slate-800 dark:text-navy-100 text-sm md:text-base group-hover:text-orange-500 transition-colors">
                                    {{ $announcement->localized('title') }}
                                </span>
                                @if($isNew)
                                    <span class="px-2 py-0.5 rounded-lg text-[9px] font-black bg-emerald-100 text-emerald-600">{{ __('جديد') }}</span>
                                @endif
                            </span>
                            <span class="flex items-center gap-2 mt-1">
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-black {{ $style['badge'] }}">{{ $style['label'] }}</span>
                                <span class="text-[11px] font-bold text-slate-400">{{ $announcement->created_at->diffForHumans() }}</span>
                            </span>
                        </span>

                        <svg class="w-4 h-4 text-slate-300 shrink-0 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
