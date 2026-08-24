@extends('layouts.dashboard')
@section('title', __('الإعلانات'))

@section('content')
<div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-10 px-4 md:px-10">
    <div class="max-w-3xl mx-auto">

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
                    'info' => ['dot' => 'bg-navy-600', 'grad' => 'from-navy-900 to-navy-800', 'badge' => 'bg-navy-100 text-navy-700', 'label' => __('معلومة')],
                    'warning' => ['dot' => 'bg-amber-500', 'grad' => 'from-amber-600 to-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'label' => __('تنبيه')],
                    'urgent' => ['dot' => 'bg-rose-500', 'grad' => 'from-rose-700 to-rose-600', 'badge' => 'bg-rose-100 text-rose-700', 'label' => __('عاجل')],
                ];
            @endphp

            <div x-data="{ open: {{ $announcements->first()->id }} }" class="bg-white dark:bg-navy-800 rounded-[1.5rem] border border-slate-100 dark:border-navy-700 divide-y divide-slate-100 dark:divide-navy-700 overflow-hidden">
                @foreach($announcements as $i => $announcement)
                    @php
                        $style = $typeStyles[$announcement->type] ?? $typeStyles['info'];
                        $isNew = $announcement->created_at->gt(now()->subDays(3));
                    @endphp
                    <div class="accordion-item" style="animation-delay: {{ $i * 50 }}ms">
                        <button type="button" @click="open = (open === {{ $announcement->id }} ? null : {{ $announcement->id }})"
                                class="w-full flex items-center gap-4 px-5 py-4 md:px-6 md:py-5 text-start hover:bg-slate-50/70 dark:hover:bg-navy-700/40 transition-colors duration-150">
                            <div class="w-10 h-10 rounded-xl overflow-hidden shrink-0 bg-gradient-to-br {{ $style['grad'] }} flex items-center justify-center">
                                @if($announcement->image)
                                    <img src="{{ $announcement->image }}" alt="" class="w-full h-full object-cover">
                                @else
                                    <span class="text-base">{{ $announcement->icon }}</span>
                                @endif
                            </div>

                            <span class="flex-1 min-w-0 flex items-center gap-3 flex-wrap">
                                <span class="font-black text-slate-800 dark:text-navy-100 text-sm md:text-base"
                                      :class="open === {{ $announcement->id }} ? 'text-gold-600' : ''">
                                    {{ $announcement->title }}
                                </span>
                                @if($isNew)
                                    <span class="px-2 py-0.5 rounded-lg text-[9px] font-black bg-emerald-100 text-emerald-600">{{ __('جديد') }}</span>
                                @endif
                            </span>

                            <span class="hidden sm:inline text-[11px] font-bold text-slate-400 shrink-0">{{ $announcement->created_at->diffForHumans() }}</span>

                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" :class="open === {{ $announcement->id }} ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        {{-- حيلة CSS Grid للطي/الفتح بحركة سلسة بدون أي مكتبة خارجية: نحرّك
                             ارتفاع صف الـ grid نفسه بين 0fr و1fr بدل قياس الارتفاع بجافاسكربت. --}}
                        <div class="grid transition-[grid-template-rows] duration-300 ease-out"
                             :class="open === {{ $announcement->id }} ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                            <div class="overflow-hidden">
                                <div class="px-5 md:px-6 pb-6">
                                    <div class="ps-6 border-s-2 border-slate-100 dark:border-navy-700 space-y-4">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-black {{ $style['badge'] }}">{{ $style['label'] }}</span>
                                            <span class="text-[11px] font-bold text-slate-400">{{ $announcement->created_at->translatedFormat('j F Y') }}</span>
                                            <span class="text-[11px] font-bold text-slate-400 flex items-center gap-1">👁 {{ $announcement->views_count }}</span>
                                        </div>

                                        @if($announcement->image)
                                            <div class="w-full max-w-md aspect-[16/9] rounded-2xl overflow-hidden relative bg-slate-50 dark:bg-navy-900">
                                                <img src="{{ $announcement->image }}" alt="" class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-50" aria-hidden="true">
                                                <img src="{{ $announcement->image }}" alt="{{ $announcement->title }}" class="absolute inset-0 w-full h-full object-contain">
                                            </div>
                                        @endif

                                        @if($announcement->content)
                                            <div class="prose prose-sm max-w-none text-slate-600 dark:text-navy-200 text-sm font-bold leading-relaxed">
                                                {!! $announcement->content !!}
                                            </div>
                                        @else
                                            <p class="text-slate-600 dark:text-navy-200 text-sm font-bold leading-relaxed whitespace-pre-line">
                                                {{ $announcement->body }}
                                            </p>
                                        @endif

                                        <div class="flex items-center gap-3 pt-1">
                                            <a href="{{ route('guest.announcements.show', $announcement) }}" class="inline-flex items-center gap-1.5 text-xs font-black text-gold-600 hover:gap-2.5 transition-all">
                                                {{ __('عرض الإعلان') }}
                                                <svg class="w-3.5 h-3.5 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </a>
                                            @if($announcement->link_url)
                                                <a href="{{ $announcement->link_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-black text-slate-500 hover:text-slate-700 transition-colors">
                                                    {{ $announcement->link_label ?: __('رابط خارجي') }} ↗
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<style>
    .accordion-item {
        opacity: 0;
        animation: accordionFadeIn .35s ease-out forwards;
    }
    @keyframes accordionFadeIn {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endsection
