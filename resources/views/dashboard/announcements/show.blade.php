@extends('layouts.dashboard')
@section('title', $announcement->title)

@section('content')
<div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-10 px-4 md:px-10">
    <div class="max-w-3xl mx-auto">

        <a href="{{ route('dashboard.announcements') }}" class="inline-flex items-center gap-2 text-xs font-black text-slate-400 hover:text-gold-600 transition-colors mb-6 group">
            <svg class="w-4 h-4 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }} transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            {{ __('كل الإعلانات') }}
        </a>

        @php
            $typeStyles = [
                'info' => ['grad' => 'from-navy-900 to-navy-800', 'badge' => 'bg-navy-100 text-navy-700', 'label' => __('معلومة')],
                'warning' => ['grad' => 'from-amber-600 to-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'label' => __('تنبيه')],
                'urgent' => ['grad' => 'from-rose-700 to-rose-600', 'badge' => 'bg-rose-100 text-rose-700', 'label' => __('عاجل')],
            ];
            $style = $typeStyles[$announcement->type] ?? $typeStyles['info'];
        @endphp

        <article class="bg-white dark:bg-navy-800 rounded-[2.5rem] border border-slate-100 dark:border-navy-700 shadow-sm overflow-hidden">
            <div class="w-full aspect-[16/9] md:aspect-[21/9] relative overflow-hidden bg-gradient-to-br {{ $style['grad'] }}">
                @if($announcement->image)
                    <img src="{{ $announcement->image }}" alt="" class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-60" aria-hidden="true">
                    <img src="{{ $announcement->image }}" alt="{{ $announcement->title }}" class="absolute inset-0 w-full h-full object-contain">
                @else
                    <div class="absolute inset-0 flex items-center justify-center">
                        <span class="text-8xl drop-shadow-lg">{{ $announcement->icon }}</span>
                    </div>
                @endif
            </div>

            <div class="p-8 md:p-10">
                <div class="flex items-center gap-3 mb-4">
                    <span class="px-3 py-1.5 rounded-xl text-[10px] font-black {{ $style['badge'] }}">{{ $style['label'] }}</span>
                    <span class="text-[11px] font-bold text-slate-400">{{ $announcement->created_at->translatedFormat('j F Y') }}</span>
                    <span class="text-[11px] font-bold text-slate-400 flex items-center gap-1">👁 {{ $announcement->views_count }} {{ __('مشاهدة') }}</span>
                </div>

                <h1 class="text-2xl md:text-3xl font-black text-slate-900 dark:text-navy-100 leading-snug mb-6">
                    {{ $announcement->title }}
                </h1>

                <div class="prose prose-sm max-w-none text-slate-600 dark:text-navy-200 font-bold leading-loose whitespace-pre-line">
                    {{ $announcement->content ?: $announcement->body }}
                </div>

                @if($announcement->link_url)
                    <a href="{{ $announcement->link_url }}" target="_blank" rel="noopener noreferrer"
                       class="mt-8 inline-flex items-center gap-2 bg-gold-600 text-white px-8 py-4 rounded-2xl font-black text-sm hover:bg-gold-700 transition-all shadow-lg shadow-gold-100 active:scale-95">
                        {{ __('التفاصيل الكاملة') }}
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                @endif
            </div>
        </article>

        @if($related->isNotEmpty())
            <div class="mt-10">
                <h2 class="text-lg font-black text-slate-800 dark:text-navy-100 mb-5">{{ __('إعلانات أخرى') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach($related as $item)
                        @php $itemStyle = $typeStyles[$item->type] ?? $typeStyles['info']; @endphp
                        <a href="{{ route('dashboard.announcements.show', $item) }}"
                           class="group bg-white dark:bg-navy-800 rounded-2xl border border-slate-100 dark:border-navy-700 p-4 flex items-center gap-3 hover:border-gold-200 hover:shadow-md transition-all active:scale-[0.98]">
                            <div class="w-12 h-12 rounded-xl bg-gradient-to-br {{ $itemStyle['grad'] }} flex items-center justify-center text-xl shrink-0 overflow-hidden">
                                @if($item->image)
                                    <img src="{{ $item->image }}" class="w-full h-full object-cover">
                                @else
                                    {{ $item->icon }}
                                @endif
                            </div>
                            <p class="text-xs font-black text-slate-800 dark:text-navy-100 line-clamp-2 group-hover:text-gold-600 transition-colors">{{ $item->title }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
