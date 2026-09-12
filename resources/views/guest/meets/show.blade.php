@extends('layouts.app')

@section('title', (app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($meet->title) : $meet->title) . ' - Orbit')
@section('meta_description', $meet->description ? (app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($meet->description) : $meet->description) : __('لقاء إرشادي مباشر مع طلاب سافروا وحققوا حلمهم الدراسي.'))

@section('content')
<div class="bg-slate-50/70 dark:bg-navy-950 min-h-screen py-10 px-4 md:px-10">
    <div class="max-w-3xl mx-auto">

        <a href="{{ route('guest.meets.index') }}" class="inline-flex items-center gap-2 text-xs font-black text-slate-400 hover:text-orange-500 transition-colors mb-6 group">
            <svg class="w-4 h-4 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }} transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            {{ __('كل اللقاءات') }}
        </a>

        <article class="bg-white dark:bg-navy-800 rounded-3xl border border-slate-100 dark:border-navy-700 shadow-sm overflow-hidden" data-aos="fade-up">
            <div class="w-full aspect-[16/9] md:aspect-[21/9] bg-gradient-to-br from-slate-900 to-orange-950 relative overflow-hidden">
                @if($meet->cover_image)
                    <img src="{{ $meet->cover_image }}" alt="" class="absolute inset-0 w-full h-full object-cover">
                @else
                    <div class="absolute inset-0 flex items-center justify-center text-6xl">🎥</div>
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent"></div>
            </div>

            <div class="p-8 md:p-10">
                <div class="flex items-center gap-3 mb-4 flex-wrap">
                    @if($meet->status === 'scheduled')
                        <span class="px-3 py-1.5 rounded-xl text-[11px] font-black bg-sky-50 text-sky-600 border border-sky-100">{{ __('قادم') }}</span>
                    @elseif($meet->status === 'completed')
                        <span class="px-3 py-1.5 rounded-xl text-[11px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">{{ __('انتهى') }}</span>
                    @else
                        <span class="px-3 py-1.5 rounded-xl text-[11px] font-black bg-rose-50 text-rose-600 border border-rose-100">{{ __('ملغى') }}</span>
                    @endif
                    <span class="text-xs font-bold text-slate-400">📅 {{ $meet->scheduled_at->translatedFormat('j F Y - h:i A') }}</span>
                    <span class="text-xs font-bold text-slate-400">👥 {{ $meet->reservations_count }} {{ __('حجزوا مقعدهم') }}</span>
                </div>

                <h1 class="text-2xl md:text-3xl font-black text-slate-900 dark:text-navy-100 mb-4">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($meet->title) : $meet->title }}</h1>

                @if($meet->description)
                    <p class="text-slate-600 dark:text-navy-300 leading-8 whitespace-pre-line mb-8">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($meet->description) : $meet->description }}</p>
                @endif

                <div class="bg-slate-50 dark:bg-navy-900 border border-slate-100 dark:border-navy-700 rounded-2xl p-6">
                    @if($meet->status !== 'scheduled')
                        <p class="text-sm font-black text-slate-500 dark:text-navy-300 text-center">
                            {{ $meet->status === 'completed' ? __('هذا اللقاء انتهى، تابعنا للقاءات القادمة.') : __('تم إلغاء هذا اللقاء.') }}
                        </p>
                    @elseif(!auth()->check())
                        <p class="text-sm font-bold text-slate-500 dark:text-navy-300 text-center mb-4">{{ __('سجّل دخول لتحجز مقعدك وتوصلك تفاصيل الانضمام.') }}</p>
                        <a href="{{ route('login') }}" class="btn-pulse block w-full text-center bg-orange-500 hover:bg-orange-600 text-white py-3.5 rounded-2xl font-black text-sm shadow-lg transition-all">
                            {{ __('سجّل دخول لحجز مقعدك') }}
                        </a>
                    @elseif($reservation)
                        <p class="text-sm font-black text-emerald-600 text-center mb-4">✓ {{ __('حجزت مقعدك بهذا اللقاء') }}</p>
                        @if($meet->isJoinable())
                            <a href="{{ $meet->meet_link }}" target="_blank" rel="noopener noreferrer" class="btn-pulse block w-full text-center bg-orange-500 hover:bg-orange-600 text-white py-3.5 rounded-2xl font-black text-sm shadow-lg transition-all mb-3">
                                {{ __('رابط الانضمام للقاء') }} ↗
                            </a>
                        @else
                            <p class="text-sm font-bold text-slate-500 dark:text-navy-300 text-center mb-3">
                                {{ __('رابط الانضمام بيظهر هون قبل موعد اللقاء بـ 10 دقائق.') }}<br>
                                <span class="text-xs text-slate-400">{{ __('موعد اللقاء') }}: {{ $meet->scheduled_at->translatedFormat('j F Y - h:i A') }}</span>
                            </p>
                        @endif
                        <form action="{{ route('dashboard.meets.cancel', $meet) }}" method="POST" onsubmit="return confirm('{{ __('إلغاء حجزك لهذا اللقاء؟') }}')">
                            @csrf @method('DELETE')
                            <button type="submit" class="block w-full text-center text-rose-500 hover:text-rose-600 text-xs font-black transition">{{ __('إلغاء الحجز') }}</button>
                        </form>
                    @else
                        <p class="text-sm font-bold text-slate-500 dark:text-navy-300 text-center mb-4">{{ __('احجز مقعدك حتى يوصلك رابط الانضمام للقاء.') }}</p>
                        <form action="{{ route('dashboard.meets.reserve', $meet) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-pulse block w-full bg-orange-500 hover:bg-orange-600 text-white py-3.5 rounded-2xl font-black text-sm shadow-lg transition-all">
                                {{ __('احجز مقعدك مجاناً') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </article>
    </div>
</div>
@endsection
