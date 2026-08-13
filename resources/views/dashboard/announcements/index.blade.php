@extends('layouts.dashboard')
@section('title', __('الإعلانات'))

@section('content')
<div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-10 px-4 md:px-10" x-data="{ filter: 'all' }">
    <div class="max-w-5xl mx-auto">

        <div class="mb-8 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black text-slate-800 dark:text-navy-100 flex items-center gap-3">
                    📢 {{ __('الإعلانات') }}
                </h1>
                <p class="text-slate-500 dark:text-navy-300 font-bold mt-2">{{ __('آخر الأخبار والمواعيد والتنبيهات الرسمية من فريق Orbit') }}</p>
            </div>

            @if($featured || $rest->isNotEmpty())
                <div class="flex items-center gap-2 overflow-x-auto pb-1">
                    @php
                        $filters = [
                            'all' => ['label' => __('الكل'), 'dot' => 'bg-slate-400'],
                            'urgent' => ['label' => __('عاجل'), 'dot' => 'bg-rose-500'],
                            'warning' => ['label' => __('تنبيه'), 'dot' => 'bg-amber-500'],
                            'info' => ['label' => __('معلومة'), 'dot' => 'bg-navy-600'],
                        ];
                    @endphp
                    @foreach($filters as $key => $f)
                        <button @click="filter = '{{ $key }}'"
                                class="shrink-0 flex items-center gap-1.5 px-4 py-2 rounded-full text-[11px] font-black border transition-all"
                                :class="filter === '{{ $key }}' ? 'bg-slate-900 dark:bg-gold-600 text-white border-slate-900 dark:border-gold-600' : 'bg-white dark:bg-navy-800 text-slate-500 dark:text-navy-300 border-slate-100 dark:border-navy-700 hover:border-slate-300'">
                            <span class="w-1.5 h-1.5 rounded-full {{ $f['dot'] }}"></span>
                            {{ $f['label'] }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        @if(!$featured)
            <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] border border-slate-100 dark:border-navy-700 p-16 text-center">
                <span class="text-6xl block mb-4">📭</span>
                <p class="text-slate-400 dark:text-navy-300 font-bold">{{ __('لا توجد إعلانات حالياً، تابعنا لاحقاً') }}</p>
            </div>
        @else
            @php
                $typeStyles = [
                    'info' => ['grad' => 'from-navy-900 to-navy-800', 'badge' => 'bg-navy-100 text-navy-700', 'accent' => 'bg-navy-600', 'label' => __('معلومة')],
                    'warning' => ['grad' => 'from-amber-600 to-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'accent' => 'bg-amber-500', 'label' => __('تنبيه')],
                    'urgent' => ['grad' => 'from-rose-700 to-rose-600', 'badge' => 'bg-rose-100 text-rose-700', 'accent' => 'bg-rose-500', 'label' => __('عاجل')],
                ];
                $fStyle = $typeStyles[$featured->type] ?? $typeStyles['info'];
            @endphp

            {{-- الإعلان المميّز: هيرو كبير بعرض الصفحة، يظهر دايماً بغض النظر عن الفلتر
                 (هو أهم إعلان بحكم ترتيب الأدمن) --}}
            <a href="{{ route('dashboard.announcements.show', $featured) }}"
               class="featured-hero group block relative rounded-[2.5rem] overflow-hidden shadow-lg hover:shadow-2xl transition-shadow duration-500 mb-10">
                <div class="w-full aspect-[16/10] md:aspect-[21/9] relative overflow-hidden bg-gradient-to-br {{ $fStyle['grad'] }}">
                    @if($featured->image)
                        <img src="{{ $featured->image }}" alt="" class="absolute inset-0 w-full h-full object-cover blur-3xl scale-125 opacity-50" aria-hidden="true">
                        <img src="{{ $featured->image }}" alt="{{ $featured->title }}" class="hero-img absolute inset-0 w-full h-full object-contain">
                    @else
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-9xl drop-shadow-2xl transition-transform duration-700 group-hover:scale-110">{{ $featured->icon }}</span>
                        </div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/10 to-transparent"></div>

                    <div class="absolute inset-x-0 bottom-0 p-6 md:p-10">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="px-3 py-1.5 rounded-xl text-[10px] font-black {{ $fStyle['badge'] }}">✨ {{ __('الأبرز') }}</span>
                            <span class="text-[11px] font-bold text-white/80">{{ $featured->created_at->translatedFormat('j F Y') }}</span>
                        </div>
                        <h2 class="text-xl md:text-3xl font-black text-white leading-snug max-w-3xl mb-2 drop-shadow">
                            {{ $featured->title }}
                        </h2>
                        <p class="text-white/80 text-sm font-bold max-w-2xl line-clamp-2 hidden md:block">
                            {{ $featured->body }}
                        </p>
                        <span class="inline-flex items-center gap-2 mt-4 text-white font-black text-sm group-hover:gap-3 transition-all">
                            {{ __('اقرأ التفاصيل') }}
                            <svg class="w-4 h-4 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </span>
                    </div>
                </div>
            </a>

            @if($rest->isNotEmpty())
                <h3 class="text-sm font-black text-slate-400 uppercase tracking-widest mb-4">{{ __('باقي الإعلانات') }}</h3>
                <div class="bg-white dark:bg-navy-800 rounded-[2rem] border border-slate-100 dark:border-navy-700 divide-y divide-slate-50 dark:divide-navy-700 overflow-hidden">
                    @foreach($rest as $i => $announcement)
                        @php $style = $typeStyles[$announcement->type] ?? $typeStyles['info']; @endphp
                        <a href="{{ route('dashboard.announcements.show', $announcement) }}"
                           x-show="filter === 'all' || filter === '{{ $announcement->type }}'"
                           x-transition
                           class="announcement-row group flex items-center gap-4 md:gap-6 p-5 md:p-6 relative overflow-hidden hover:bg-slate-50/70 dark:hover:bg-navy-700/40 transition-colors duration-200"
                           style="animation-delay: {{ $i * 60 }}ms">

                            <span class="absolute inset-y-0 {{ app()->getLocale() === 'en' ? 'left-0' : 'right-0' }} w-0 group-hover:w-1.5 {{ $style['accent'] }} transition-all duration-300"></span>

                            <div class="w-16 h-16 md:w-20 md:h-20 rounded-2xl overflow-hidden relative shrink-0 bg-gradient-to-br {{ $style['grad'] }} flex items-center justify-center">
                                @if($announcement->image)
                                    <img src="{{ $announcement->image }}" alt="" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                                @else
                                    <span class="text-3xl">{{ $announcement->icon }}</span>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 rounded-lg text-[9px] font-black {{ $style['badge'] }}">{{ $style['label'] }}</span>
                                    @if($announcement->created_at->gt(now()->subDays(3)))
                                        <span class="px-2 py-0.5 rounded-lg text-[9px] font-black bg-emerald-100 text-emerald-600">{{ __('جديد') }}</span>
                                    @endif
                                    <span class="text-[10px] font-bold text-slate-400">{{ $announcement->created_at->diffForHumans() }}</span>
                                </div>
                                <h4 class="font-black text-slate-800 dark:text-navy-100 text-sm md:text-base leading-snug truncate group-hover:text-gold-600 transition-colors">
                                    {{ $announcement->title }}
                                </h4>
                                <p class="text-slate-400 dark:text-navy-300 text-xs font-bold truncate hidden sm:block mt-0.5">
                                    {{ $announcement->body }}
                                </p>
                            </div>

                            <svg class="w-5 h-5 text-slate-300 shrink-0 transition-all duration-300 group-hover:text-gold-600 {{ app()->getLocale() === 'en' ? 'group-hover:translate-x-1' : 'group-hover:-translate-x-1 rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>

<style>
    .featured-hero {
        opacity: 0;
        animation: heroFadeIn .6s ease-out forwards;
    }
    .featured-hero .hero-img {
        animation: heroKenBurns 18s ease-in-out infinite alternate;
    }
    @keyframes heroFadeIn {
        from { opacity: 0; transform: scale(0.98); }
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes heroKenBurns {
        from { transform: scale(1); }
        to { transform: scale(1.06); }
    }
    .announcement-row {
        opacity: 0;
        animation: rowFadeIn .4s ease-out forwards;
    }
    @keyframes rowFadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endsection
