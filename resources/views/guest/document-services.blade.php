@extends('layouts.app')

@section('title', __('استخراج الأوراق الرسمية - Orbit'))
@section('meta_description', __('نساعدك تستخرج أوراقك الرسمية من الوزارات الفلسطينية (شهادة التوجيهي، عدم محكومية، تصديق شهادات وغيرها) بدون ما تتعب أو تحتاج تحضر بنفسك.'))

@section('content')
{{-- ========================= HERO ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-20 sm:py-24 px-6">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[26rem] w-[26rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto text-center" data-aos="fade-up">
        <span class="inline-flex items-center gap-2 bg-white/90 dark:bg-navy-900/90 border border-orange-100 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-full text-sm font-black shadow-sm mb-6">
            <span>✦</span>
            {{ __('خدمة إضافية من Orbit') }}
        </span>

        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
            {{ __('استخراج') }}
            <span class="grad-text">{{ __('أوراقك الرسمية') }}</span>
        </h1>

        <p class="mt-6 text-base sm:text-lg leading-8 text-slate-500 dark:text-navy-300 max-w-2xl mx-auto">
            {{ __('كثير من الطلاب مشغولين بالدراسة أو خارج البلاد وقت التقديم على المنح، وما بيقدروا يروحوا للوزارات بنفسهم. فريق Orbit بيتابع استخراج أوراقك الرسمية من الجهات الحكومية الفلسطينية نيابة عنك، وبيوصلك المستند جاهز.') }}
        </p>
    </div>
</section>

@if(!$serviceEnabled)
{{-- الخدمة متوقفة مؤقتاً --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24">
    <div data-aos="zoom-in" class="max-w-2xl mx-auto text-center bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-14 shadow-sm">
        <div class="text-5xl mb-6">🛠️</div>
        <h2 class="text-2xl font-black text-slate-900 dark:text-navy-100 mb-4">{{ __('الخدمة متوقفة مؤقتاً') }}</h2>
        <p class="text-slate-500 dark:text-navy-300 leading-7 max-w-lg mx-auto mb-8">
            {{ __('مندوب استخراج الأوراق الرسمية مش متوفر حالياً، وبنشتغل على تفعيل الخدمة من جديد قريباً. تابعنا أو تواصل معنا لأي استفسار.') }}
        </p>
        <a href="{{ route('guest.contact') }}" class="inline-block bg-orange-500 hover:bg-orange-600 text-white px-10 py-4 rounded-2xl font-black shadow-xl transition-all">
            {{ __('تواصل معنا') }}
        </a>
    </div>
</section>
@else
{{-- المستندات المتاحة --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-slate-50/70 dark:bg-navy-900">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-14">
            <span class="text-orange-500 font-black text-sm">{{ __('المستندات') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('المستندات اللي بنساعدك فيها') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 mt-4 max-w-xl mx-auto">{{ __('قائمة بأهم الأوراق الرسمية المطلوبة عادة للتقديم على المنح والسفارات، ومصدرها الرسمي.') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($documents as $index => $doc)
            <div data-aos="fade-up" data-aos-delay="{{ $index * 100 }}" class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-7 hover:-translate-y-2 hover:shadow-xl transition-all duration-300">
                <div class="w-14 h-14 rounded-2xl bg-orange-50 dark:bg-orange-500/10 flex items-center justify-center text-2xl mb-5">
                    {{ $doc->icon }}
                </div>
                <h3 class="font-black text-lg text-slate-900 dark:text-navy-100 mb-2 leading-snug">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($doc->title) : $doc->title }}</h3>
                <span class="inline-block bg-slate-100 dark:bg-navy-700 text-slate-600 dark:text-navy-200 px-3 py-1 rounded-lg text-[11px] font-black mb-4">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($doc->source) : $doc->source }}</span>
                <p class="text-sm leading-7 text-slate-500 dark:text-navy-300">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($doc->description) : $doc->description }}</p>
                @if($doc->show_price && $doc->price !== null)
                    <p class="text-sm font-black text-orange-500 mt-4">💰 {{ rtrim(rtrim(number_format($doc->price, 2), '0'), '.') }}₪</p>
                @endif
            </div>
            @endforeach
        </div>

        <p class="text-center text-slate-400 dark:text-navy-300 font-bold text-sm mt-10">
            {{ __('محتاج مستند رسمي تاني مو موجود بالقائمة؟ تواصل معنا وبنشوف كيف نقدر نساعدك.') }}
        </p>
    </div>
</section>

{{-- كيف تعمل الخدمة --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-white dark:bg-navy-900">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-14">
            <span class="text-orange-500 font-black text-sm">{{ __('بكل بساطة') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('كيف تعمل الخدمة؟') }}</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 relative">
            <div class="hidden md:block absolute top-16 left-[18%] right-[18%] border-t-2 border-dashed border-orange-100 dark:border-navy-700"></div>
            @php
                $steps = [
                    ['1', __('تواصل معنا'), __('حدد المستند المطلوب استخراجه وأرسل بياناتك الأساسية عبر صفحة التواصل.')],
                    ['2', __('نتابع الإجراءات'), __('فريقنا بيتابع الإجراءات مباشرة مع الجهة الحكومية المختصة نيابة عنك.')],
                    ['3', __('يوصلك المستند'), __('بمجرد ما يكون المستند جاهز، بنوصلك إياه أو نرشدك لطريقة استلامه.')],
                ];
            @endphp
            @foreach($steps as $index => $step)
            <div data-aos="fade-up" data-aos-delay="{{ $index * 150 }}" class="relative z-10 bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-8 text-center shadow-sm hover:shadow-xl transition-all duration-300">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-orange-500 text-white flex items-center justify-center text-xl font-black shadow-lg shadow-orange-100 mb-6">{{ $step[0] }}</div>
                <h3 class="font-black text-xl text-slate-900 dark:text-navy-100 mb-3">{{ $step[1] }}</h3>
                <p class="text-sm leading-7 text-slate-500 dark:text-navy-300">{{ $step[2] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24">
    <div data-aos="zoom-in-up" class="max-w-6xl mx-auto rounded-[2.5rem] bg-gradient-to-l from-slate-950 via-slate-900 to-orange-950 px-7 sm:px-12 py-14 sm:py-16 text-center text-white relative overflow-hidden shadow-2xl">
        <div class="relative z-10 max-w-2xl mx-auto">
            <span class="inline-block bg-white/10 border border-white/10 px-4 py-2 rounded-full text-sm font-bold mb-5">{{ __('جاهز تبدأ؟') }}</span>
            <h2 class="text-3xl sm:text-5xl font-black leading-tight mb-5">{{ __('خلي فريق Orbit يهتم بالباقي') }}</h2>
            <p class="text-white/70 text-base sm:text-lg leading-8 mb-9">{{ __('تواصل معنا وحدد المستند اللي محتاجه.') }}</p>
            <a href="{{ route('guest.contact') }}" class="inline-flex items-center justify-center gap-3 bg-orange-500 hover:bg-orange-400 text-white font-black px-10 py-4 rounded-2xl shadow-xl transition-all hover:scale-105">
                {{ __('تواصل معنا الآن') }}
                <span>←</span>
            </a>
        </div>
        <div class="absolute -top-32 -left-32 w-72 h-72 rounded-full bg-orange-500/20 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 w-96 h-96 rounded-full bg-orange-400/10 blur-3xl"></div>
    </div>
</section>
@endif
@endsection
