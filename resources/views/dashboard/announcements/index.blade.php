@extends('layouts.dashboard')
@section('title', __('الإعلانات'))

@section('content')
<div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-10 px-4 md:px-10">
    <div class="max-w-4xl mx-auto">

        <div class="mb-8">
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
            @php
                $typeStyles = [
                    'info' => ['ring' => 'ring-navy-600', 'grad' => 'from-navy-900 to-navy-800', 'badge' => 'bg-navy-100 text-navy-700', 'accent' => 'bg-navy-600', 'label' => __('معلومة')],
                    'warning' => ['ring' => 'ring-amber-500', 'grad' => 'from-amber-600 to-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'accent' => 'bg-amber-500', 'label' => __('تنبيه')],
                    'urgent' => ['ring' => 'ring-rose-500', 'grad' => 'from-rose-700 to-rose-600', 'badge' => 'bg-rose-100 text-rose-700', 'accent' => 'bg-rose-500', 'label' => __('عاجل')],
                ];
            @endphp

            {{-- شريط القصص: دوائر قابلة للتمرير أفقياً للتصفح السريع، كل دائرة تفتح
                 صفحة الإعلان مباشرة - مستوحى من قصص انستقرام/واتساب. --}}
            <div class="flex gap-4 overflow-x-auto pb-4 mb-8 -mx-1 px-1" style="scrollbar-width: thin;">
                @foreach($announcements as $i => $announcement)
                    @php
                        $style = $typeStyles[$announcement->type] ?? $typeStyles['info'];
                        $isNew = $announcement->created_at->gt(now()->subDays(3));
                    @endphp
                    <a href="{{ route('dashboard.announcements.show', $announcement) }}"
                       class="story-bubble shrink-0 flex flex-col items-center gap-2 w-20 group"
                       style="animation-delay: {{ $i * 60 }}ms">
                        <div class="w-[68px] h-[68px] rounded-full ring-2 {{ $style['ring'] }} {{ $isNew ? 'animate-pulse' : '' }} p-[3px] transition-transform duration-300 group-hover:scale-105 group-active:scale-95">
                            <div class="w-full h-full rounded-full bg-white dark:bg-navy-900 p-[2px]">
                                <div class="w-full h-full rounded-full overflow-hidden bg-gradient-to-br {{ $style['grad'] }} flex items-center justify-center">
                                    @if($announcement->image)
                                        <img src="{{ $announcement->image }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-2xl">{{ $announcement->icon }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="text-[10px] font-black text-slate-600 dark:text-navy-200 text-center leading-tight line-clamp-2 group-hover:text-gold-600 transition-colors">
                            {{ mb_strlen($announcement->title) > 20 ? mb_substr($announcement->title, 0, 20) . '…' : $announcement->title }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- القائمة التفصيلية: نفس ترتيب شريط القصص، بالتفاصيل الكاملة --}}
            <div class="bg-white dark:bg-navy-800 rounded-[2rem] border border-slate-100 dark:border-navy-700 divide-y divide-slate-50 dark:divide-navy-700 overflow-hidden">
                @foreach($announcements as $i => $announcement)
                    @php
                        $style = $typeStyles[$announcement->type] ?? $typeStyles['info'];
                        $isNew = $announcement->created_at->gt(now()->subDays(3));
                    @endphp
                    <a href="{{ route('dashboard.announcements.show', $announcement) }}"
                       class="announcement-row group flex items-center gap-4 md:gap-6 p-5 md:p-6 relative overflow-hidden hover:bg-slate-50/70 dark:hover:bg-navy-700/40 transition-colors duration-200"
                       style="animation-delay: {{ 300 + $i * 60 }}ms">

                        <span class="absolute inset-y-0 {{ app()->getLocale() === 'en' ? 'left-0' : 'right-0' }} w-0 group-hover:w-1.5 {{ $style['accent'] }} transition-all duration-300"></span>

                        <div class="w-14 h-14 md:w-16 md:h-16 rounded-2xl overflow-hidden relative shrink-0 bg-gradient-to-br {{ $style['grad'] }} flex items-center justify-center">
                            @if($announcement->image)
                                <img src="{{ $announcement->image }}" alt="" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                            @else
                                <span class="text-2xl">{{ $announcement->icon }}</span>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="px-2 py-0.5 rounded-lg text-[9px] font-black {{ $style['badge'] }}">{{ $style['label'] }}</span>
                                @if($isNew)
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

                        <span class="text-[10px] font-bold text-slate-400 shrink-0 hidden md:flex items-center gap-1">👁 {{ $announcement->views_count }}</span>

                        <svg class="w-5 h-5 text-slate-300 shrink-0 transition-all duration-300 group-hover:text-gold-600 {{ app()->getLocale() === 'en' ? 'group-hover:translate-x-1' : 'group-hover:-translate-x-1 rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

<style>
    .story-bubble, .announcement-row {
        opacity: 0;
        animation: itemFadeIn .4s ease-out forwards;
    }
    @keyframes itemFadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endsection
