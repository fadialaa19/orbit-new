@extends('layouts.app')

@section('title', __('سياسة الخصوصية وشروط الاستخدام'))

@section('content')
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-16 px-6">
    <div class="max-w-4xl mx-auto">
        <div class="text-center mb-10">
            <span class="inline-flex bg-orange-100 text-orange-700 px-4 py-2 rounded-full text-xs font-black">{{ app()->getLocale() === 'en' ? 'Last updated: September 2026' : 'آخر تحديث: سبتمبر 2026' }}</span>
            <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white mt-5">{{ __('سياسة الخصوصية وشروط الاستخدام') }}</h1>
            <p class="text-slate-500 dark:text-navy-300 mt-4 leading-8">{{ app()->getLocale() === 'en' ? 'Orbit Platform' : 'منصة أوربت (Orbit)' }}</p>
        </div>

        <article class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-[2rem] p-6 sm:p-10 shadow-sm space-y-9 text-slate-600 dark:text-navy-200 leading-8">
            @include('guest.partials.privacy-policy-content')
        </article>
    </div>
</section>

<style>.policy-title{font-size:1.1rem;font-weight:900;color:#c2410c;margin-bottom:.65rem}.dark .policy-title{color:#fb923c}</style>
@endsection
