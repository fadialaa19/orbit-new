@extends('layouts.dashboard')
@section('title', __('الإعلانات'))

@section('content')
<div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-10 px-4 md:px-10">
    <div class="max-w-7xl mx-auto">

        <div class="mb-10">
            <h1 class="text-3xl font-black text-slate-800 dark:text-navy-100 flex items-center gap-3">
                📢 {{ __('الإعلانات') }}
            </h1>
            <p class="text-slate-500 dark:text-navy-300 font-bold mt-2">{{ __('آخر الأخبار والمواعيد والتنبيهات الرسمية من فريق Orbit') }}</p>
        </div>

        @if($announcements->isEmpty())
            <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] border border-slate-100 dark:border-navy-700 p-16 text-center">
                <span class="text-6xl block mb-4">📭</span>
                <p class="text-slate-400 dark:text-navy-300 font-bold">{{ __('لا توجد إعلانات حالياً، تابعنا لاحقاً') }}</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @php
                    $typeStyles = [
                        'info' => ['grad' => 'from-navy-900 to-navy-800', 'badge' => 'bg-navy-100 text-navy-700 dark:bg-navy-700 dark:text-navy-100', 'label' => __('معلومة')],
                        'warning' => ['grad' => 'from-amber-600 to-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'label' => __('تنبيه')],
                        'urgent' => ['grad' => 'from-rose-700 to-rose-600', 'badge' => 'bg-rose-100 text-rose-700', 'label' => __('عاجل')],
                    ];
                @endphp
                @foreach($announcements as $i => $announcement)
                    @php $style = $typeStyles[$announcement->type] ?? $typeStyles['info']; @endphp
                    {{-- عنصر خارجي لأنيميشن الظهور المتدرّج (opacity/translateY)، وعنصر
                         داخلي منفصل لتأثير الميلان مع حركة الماوس - فصلناهم عشان الـ
                         transform تبع الأنيميشن ما يلغي transform تبع الميلان (وبالعكس). --}}
                    <div class="announcement-card" style="animation-delay: {{ $i * 70 }}ms">
                        <a href="{{ route('dashboard.announcements.show', $announcement) }}"
                           x-data="{ rx: 0, ry: 0 }"
                           @mousemove="const r = $el.getBoundingClientRect(); ry = (((event.clientX - r.left) / r.width) - 0.5) * 8; rx = -(((event.clientY - r.top) / r.height) - 0.5) * 8;"
                           @mouseleave="rx = 0; ry = 0"
                           :style="`transform: perspective(1000px) rotateX(${rx}deg) rotateY(${ry}deg)`"
                           class="group flex flex-col h-full bg-white dark:bg-navy-800 rounded-[2rem] border border-slate-100 dark:border-navy-700 shadow-sm hover:shadow-2xl transition-shadow duration-300 overflow-hidden relative active:scale-[0.98]">

                        <div class="w-full aspect-[16/9] relative overflow-hidden bg-gradient-to-br {{ $style['grad'] }}">
                            @if($announcement->image)
                                <img src="{{ $announcement->image }}" alt="" class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-60" aria-hidden="true">
                                <img src="{{ $announcement->image }}" alt="{{ $announcement->title }}" class="absolute inset-0 w-full h-full object-contain transition-transform duration-500 group-hover:scale-105">
                            @else
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <span class="text-6xl drop-shadow-lg transition-transform duration-500 group-hover:scale-125 group-hover:-rotate-6">{{ $announcement->icon }}</span>
                                </div>
                            @endif

                            <span class="absolute top-3 {{ app()->getLocale() === 'en' ? 'left-3' : 'right-3' }} px-3 py-1.5 rounded-xl text-[10px] font-black {{ $style['badge'] }} shadow">
                                {{ $style['label'] }}
                            </span>

                            @if($announcement->created_at->gt(now()->subDays(3)))
                                <span class="absolute top-3 {{ app()->getLocale() === 'en' ? 'right-3' : 'left-3' }} px-3 py-1.5 rounded-xl text-[10px] font-black bg-emerald-500 text-white shadow animate-pulse">
                                    ✨ {{ __('جديد') }}
                                </span>
                            @endif
                        </div>

                        <div class="p-6 flex-1 flex flex-col">
                            <h3 class="font-black text-slate-900 dark:text-navy-100 text-base leading-snug mb-2 group-hover:text-gold-600 transition-colors">
                                {{ $announcement->title }}
                            </h3>
                            <p class="text-slate-500 dark:text-navy-300 text-xs font-bold leading-relaxed line-clamp-2 flex-1">
                                {{ $announcement->body }}
                            </p>

                            <div class="flex items-center justify-between mt-4 pt-4 border-t border-slate-50 dark:border-navy-700">
                                <span class="text-[10px] font-bold text-slate-400 flex items-center gap-1">
                                    👁 {{ $announcement->views_count }} {{ __('مشاهدة') }}
                                </span>
                                <span class="text-xs font-black text-gold-600 flex items-center gap-1 group-hover:gap-2 transition-all">
                                    {{ __('اقرأ المزيد') }}
                                    <svg class="w-3.5 h-3.5 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </span>
                            </div>
                        </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<style>
    .announcement-card {
        opacity: 0;
        animation: announcementFadeInUp .5s ease-out forwards;
        will-change: transform;
    }
    @keyframes announcementFadeInUp {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endsection
