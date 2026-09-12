@extends('layouts.app')

@section('title', __('اللقاءات الإرشادية - Orbit'))
@section('meta_description', __('لقاءات مباشرة مع طلاب سافروا وحققوا حلمهم الدراسي، يشاركون تجربتهم ويرشدونك خطوة بخطوة.'))

@section('content')
{{-- ========================= HERO ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-20 sm:py-24 px-6">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[26rem] w-[26rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto text-center" data-aos="fade-up">
        <span class="inline-flex items-center gap-2 bg-white/90 dark:bg-navy-900/90 border border-orange-100 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-full text-sm font-black shadow-sm mb-6">
            <span>🎥</span>
            {{ __('لقاءات مباشرة') }}
        </span>

        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
            {{ __('اللقاءات') }}
            <span class="grad-text">{{ __('الإرشادية') }}</span>
        </h1>

        <p class="mt-6 text-base sm:text-lg leading-8 text-slate-500 dark:text-navy-300 max-w-2xl mx-auto">
            {{ __('طلاب سافروا وحققوا حلمهم الدراسي بيشاركوك تجربتهم الحقيقية على المباشر، ويجاوبوا على كل أسئلتك.') }}
        </p>
    </div>
</section>

{{-- ========================= LIST ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24 -mt-6 sm:-mt-10 relative z-10">
    <div class="max-w-5xl mx-auto">
        @if($meets->isEmpty())
            <div class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-16 text-center shadow-sm">
                <span class="text-6xl block mb-4">📭</span>
                <p class="text-slate-400 dark:text-navy-300 font-bold">{{ __('لا توجد لقاءات مجدولة حالياً، تابعنا لاحقاً') }}</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($meets as $meet)
                <a href="{{ route('guest.meets.show', $meet) }}" data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}"
                   class="group bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="w-full aspect-[16/9] bg-gradient-to-br from-slate-900 to-orange-950 relative overflow-hidden">
                        @if($meet->cover_image)
                            <img src="{{ $meet->cover_image }}" alt="" class="absolute inset-0 w-full h-full object-cover">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center text-5xl">🎥</div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>
                        <span class="absolute bottom-3 right-3 bg-white/90 dark:bg-navy-900/90 text-slate-800 dark:text-navy-100 px-3 py-1.5 rounded-xl text-xs font-black">
                            📅 {{ $meet->scheduled_at->translatedFormat('j F - h:i A') }}
                        </span>
                    </div>
                    <div class="p-6">
                        <h3 class="font-black text-lg text-slate-900 dark:text-navy-100 mb-2 group-hover:text-orange-500 transition-colors">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($meet->title) : $meet->title }}</h3>
                        @if($meet->description)
                            <p class="text-sm leading-7 text-slate-500 dark:text-navy-300 line-clamp-2 mb-4">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($meet->description) : $meet->description }}</p>
                        @endif
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black text-slate-400">👥 {{ $meet->reservations_count }} {{ __('حجزوا مقعدهم') }}</span>
                            <span class="inline-flex items-center gap-1.5 text-orange-500 font-black text-sm">
                                {{ __('التفاصيل والحجز') }}
                                <svg class="w-4 h-4 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>

            @if($meets->hasPages())
            <div class="mt-10 flex justify-center">
                {{ $meets->links() }}
            </div>
            @endif
        @endif
    </div>
</section>
@endsection
