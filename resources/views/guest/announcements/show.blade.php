@extends('layouts.app')
@section('title', $announcement->title . ' - Orbit')
@php
    $metaExcerpt = strip_tags($announcement->content ?: $announcement->body);
    $metaExcerpt = mb_strlen($metaExcerpt) > 160 ? mb_substr($metaExcerpt, 0, 160) . '…' : $metaExcerpt;
@endphp
@section('meta_description', $metaExcerpt)

@section('content')
<div class="bg-slate-50/70 dark:bg-navy-950 min-h-screen py-10 px-4 md:px-10" x-data="{ copied: false }">
    <div class="max-w-3xl mx-auto">

        <a href="{{ auth()->check() ? route('dashboard.announcements') : url('/') }}" class="inline-flex items-center gap-2 text-xs font-black text-slate-400 hover:text-orange-500 transition-colors mb-6 group">
            <svg class="w-4 h-4 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }} transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            {{ auth()->check() ? __('كل الإعلانات') : __('الصفحة الرئيسية') }}
        </a>

        @php
            $typeStyles = [
                'info' => ['grad' => 'from-slate-900 to-slate-800', 'badge' => 'bg-slate-100 dark:bg-navy-700 text-slate-700 dark:text-navy-200', 'label' => __('معلومة')],
                'warning' => ['grad' => 'from-amber-600 to-amber-500', 'badge' => 'bg-amber-100 text-amber-700', 'label' => __('تنبيه')],
                'urgent' => ['grad' => 'from-rose-700 to-rose-600', 'badge' => 'bg-rose-100 text-rose-700', 'label' => __('عاجل')],
            ];
            $style = $typeStyles[$announcement->type] ?? $typeStyles['info'];
        @endphp

        <article class="bg-white dark:bg-navy-800 rounded-3xl border border-slate-100 dark:border-navy-700 shadow-sm overflow-hidden" data-aos="fade-up">
            <div class="p-8 md:p-10 pb-0">
                <div class="flex items-center gap-3 mb-4">
                    <span class="px-3 py-1.5 rounded-xl text-[10px] font-black {{ $style['badge'] }}">{{ $style['label'] }}</span>
                    <span class="text-[11px] font-bold text-slate-400">{{ $announcement->created_at->translatedFormat('j F Y') }}</span>
                    <span class="text-[11px] font-bold text-slate-400 flex items-center gap-1">👁 {{ number_format($announcement->views_count) }} {{ __('مشاهدة') }}</span>
                </div>

                <h1 class="text-2xl md:text-4xl font-black text-slate-900 dark:text-navy-100 leading-snug mb-2">
                    {{ $announcement->title }}
                </h1>
                <p class="text-xs font-bold text-slate-400 mb-6">Orbit &middot; {{ __('فريق المنصة') }}</p>
            </div>

            @if($announcement->image)
                <div class="w-full aspect-[16/9] md:aspect-[21/9] relative overflow-hidden bg-gradient-to-br {{ $style['grad'] }}">
                    <img src="{{ $announcement->image }}" alt="" class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-60" aria-hidden="true">
                    <img src="{{ $announcement->image }}" alt="{{ $announcement->title }}" class="absolute inset-0 w-full h-full object-contain">
                </div>
            @endif

            <div class="p-8 md:p-10">
                @if($announcement->content)
                    <div class="prose prose-lg max-w-none text-slate-600 dark:text-navy-200 font-bold leading-loose">
                        {!! $announcement->content !!}
                    </div>
                @else
                    <div class="prose prose-lg max-w-none text-slate-600 dark:text-navy-200 font-bold leading-loose whitespace-pre-line">
                        {{ $announcement->body }}
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 mt-8 pt-8 border-t border-slate-100 dark:border-navy-700">
                    @if($announcement->link_url)
                        @if($isLoggedInStudent)
                            <a href="{{ $announcement->link_url }}" target="_blank" rel="noopener noreferrer"
                               class="btn-pulse inline-flex items-center gap-2 bg-orange-500 hover:bg-orange-600 text-white px-8 py-4 rounded-2xl font-black text-sm transition-all shadow-lg active:scale-95">
                                {{ $announcement->link_label ?: __('التفاصيل الكاملة') }}
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center gap-2 bg-orange-500 hover:bg-orange-600 text-white px-8 py-4 rounded-2xl font-black text-sm transition-all shadow-lg active:scale-95">
                                🔒 {{ __('سجّل دخول لمتابعة الرابط') }}
                            </a>
                        @endif
                    @endif

                    <button type="button"
                            @click="navigator.clipboard.writeText('{{ route('guest.announcements.show', $announcement) }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex items-center gap-2 bg-slate-100 dark:bg-navy-700 text-slate-600 dark:text-navy-200 hover:bg-slate-200 dark:hover:bg-navy-600 px-6 py-4 rounded-2xl font-black text-sm transition-all active:scale-95">
                        <svg x-show="!copied" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367 2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                        <svg x-show="copied" x-cloak class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="copied ? '{{ __('تم نسخ الرابط ✓') }}' : '{{ __('نسخ رابط الإعلان') }}'"></span>
                    </button>
                </div>

                @if($announcement->link_url && !$isLoggedInStudent)
                    <p class="text-[11px] font-bold text-slate-400 mt-3">{{ __('هذا الرابط متاح فقط للطلاب المسجّلين بالمنصة - سجّل حساب مجاني للمتابعة.') }}</p>
                @endif
            </div>
        </article>

        @if($related->isNotEmpty())
            <div class="mt-10" data-aos="fade-up">
                <h2 class="text-lg font-black text-slate-800 dark:text-navy-100 mb-5">{{ __('إعلانات أخرى') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach($related as $item)
                        @php $itemStyle = $typeStyles[$item->type] ?? $typeStyles['info']; @endphp
                        <a href="{{ route('guest.announcements.show', $item) }}"
                           class="group bg-white dark:bg-navy-800 rounded-2xl border border-slate-100 dark:border-navy-700 p-4 flex items-center gap-3 hover:border-orange-200 hover:shadow-md transition-all active:scale-[0.98]">
                            <div class="w-12 h-12 rounded-xl bg-gradient-to-br {{ $itemStyle['grad'] }} flex items-center justify-center text-xl shrink-0 overflow-hidden">
                                @if($item->image)
                                    <img src="{{ $item->image }}" loading="lazy" class="w-full h-full object-cover">
                                @else
                                    {{ $item->icon }}
                                @endif
                            </div>
                            <p class="text-xs font-black text-slate-800 dark:text-navy-100 line-clamp-2 group-hover:text-orange-500 transition-colors">{{ $item->title }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
