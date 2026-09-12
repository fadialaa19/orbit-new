@extends('layouts.app')

@section('title', __('عن المنصة - Orbit'))
@section('meta_description', __('تعرّف على Orbit، المنصة العربية الذكية التي تساعد الطلاب على اكتشاف المنح الدراسية حول العالم والتقديم عليها بثقة.'))

@section('content')
{{-- ========================= HERO ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-20 sm:py-24 px-6">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[26rem] w-[26rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-4xl mx-auto text-center" data-aos="fade-up">
        <span class="inline-flex items-center gap-2 bg-white/90 dark:bg-navy-900/90 border border-orange-100 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-full text-sm font-black shadow-sm mb-6">
            <span>✦</span>
            {{ __('منصة مدعومة بالذكاء الاصطناعي') }}
        </span>

        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
            Orbit {{ __('يحقق') }}
            <span class="block grad-text mt-2">{{ __('حلمك الدراسي') }}</span>
        </h1>

        <p class="mt-6 text-base sm:text-lg leading-8 text-slate-500 dark:text-navy-300 max-w-2xl mx-auto">
            {{ __('نحن هنا لنفتح لك أبواب العالم الأكاديمي. منصة شاملة تجمع بين التكنولوجيا المتقدمة وخبرة الطلاب لضمان نجاحك في الحصول على أفضل المنح الدراسية.') }}
        </p>

        <div class="flex flex-wrap gap-3 justify-center mt-8">
            <a href="{{ route('register') }}" class="btn-pulse inline-flex items-center justify-center gap-3 bg-orange-500 hover:bg-orange-600 text-white px-8 py-4 rounded-2xl font-black shadow-xl transition-all duration-300 hover:-translate-y-1">
                {{ __('ابدأ رحلتك الآن') }}
                <span class="text-xl">←</span>
            </a>
            <a href="{{ route('guest.scholarships') }}" class="inline-flex items-center justify-center gap-2 bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 hover:border-orange-200 hover:bg-orange-50/50 text-slate-800 dark:text-navy-100 px-8 py-4 rounded-2xl font-black shadow-sm transition-all duration-300">
                {{ __('استكشف المنح') }}
            </a>
        </div>
    </div>
</section>

{{-- ========================= STATS ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-16 px-6 bg-white dark:bg-navy-900">
    <div class="max-w-6xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-5">
        @foreach([
            ['+' . $studentsCount, __('طالب ناجح'), '👨‍🎓'],
            ['+' . $scholarshipsCount, __('منحة متاحة'), '🏆'],
            ['+' . $universitiesCount, __('جامعة شريكة'), '🏫'],
            ['24/7', __('دعم ذكي'), '🤖']
        ] as $index => $stat)
        <div data-aos="fade-up" data-aos-delay="{{ $index * 100 }}" class="text-center bg-slate-50/70 dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-6">
            <div class="text-3xl mb-3">{{ $stat[2] }}</div>
            <div class="text-2xl font-black grad-text">{{ $stat[0] }}</div>
            <div class="text-sm font-bold text-slate-500 dark:text-navy-300 mt-1">{{ $stat[1] }}</div>
        </div>
        @endforeach
    </div>
</section>

{{-- ========================= STUDENT JOURNEY ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-slate-50/70 dark:bg-navy-900">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-14">
            <span class="text-orange-500 font-black text-sm">{{ __('بكل بساطة') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('رحلة الطالب') }} {{ __('معنا') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 mt-4 max-w-xl mx-auto">{{ __('ثلاث خطوات بسيطة تحول حلمك إلى واقع ملموس.') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 relative">
            <div class="hidden md:block absolute top-16 left-[18%] right-[18%] border-t-2 border-dashed border-orange-100 dark:border-navy-700"></div>

            @php
                $journeySteps = [
                    [
                        '1', __('إنشاء حسابك'),
                        [__('املأ ملفك الشخصي في 3 دقائق'), __('اختبار القبول المجاني')],
                    ],
                    [
                        '2', __('مطابقة ذكية'),
                        [__('تحليل ملفك بذكاء اصطناعي متقدم'), __('عرض أفضل المنح المطابقة لك'), __('تنبيهات فورية للمواعيد')],
                    ],
                    [
                        '3', __('التقديم والمتابعة'),
                        [__('دليل خطوة بخطوة للتقديم'), __('مراجعة الوثائق مجاناً'), __('تتبع حالة القبول فوري')],
                    ],
                ];
            @endphp
            @foreach($journeySteps as $index => $step)
            <div data-aos="fade-up" data-aos-delay="{{ $index * 150 }}" class="relative z-10 bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-8 text-center shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-orange-500 text-white flex items-center justify-center text-xl font-black shadow-lg shadow-orange-100 mb-6">{{ $step[0] }}</div>
                <h3 class="font-black text-xl text-slate-900 dark:text-navy-100 mb-5">{{ $step[1] }}</h3>
                <ul class="space-y-3 text-right">
                    @foreach($step[2] as $point)
                    <li class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-emerald-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span class="text-sm leading-6 text-slate-600 dark:text-navy-300 font-bold">{{ $point }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- فريقنا: انتقل هذا القسم للصفحة الرئيسية ليكون أكثر بروزاً --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-16 px-6 bg-white dark:bg-navy-900 text-center">
    <a href="{{ route('home') }}#team" class="inline-flex items-center gap-2 text-orange-500 font-black hover:underline">
        {{ __('تعرّف على فريقنا من الصفحة الرئيسية') }}
        <span>{{ app()->getLocale() === 'en' ? '→' : '←' }}</span>
    </a>
</section>

{{-- ========================= CTA ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24">
    <div data-aos="zoom-in-up" class="max-w-6xl mx-auto rounded-[2.5rem] bg-gradient-to-l from-slate-950 via-slate-900 to-orange-950 px-7 sm:px-12 py-14 sm:py-16 text-center text-white relative overflow-hidden shadow-2xl">
        <div class="relative z-10 max-w-2xl mx-auto">
            <span class="inline-block bg-white/10 border border-white/10 px-4 py-2 rounded-full text-sm font-bold mb-5">{{ __('هل أنت جاهز؟') }}</span>
            <h2 class="text-3xl sm:text-5xl font-black leading-tight mb-5">{{ __('انضم لآلاف الطلاب الذين غيّروا مستقبلهم') }}</h2>
            <p class="text-white/70 text-base sm:text-lg leading-8 mb-9">{{ __('ابدأ رحلتك مع Orbit اليوم واكتشف المنح الأنسب لك.') }}</p>
            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-3 bg-orange-500 hover:bg-orange-400 text-white font-black px-10 py-4 rounded-2xl shadow-xl transition-all hover:scale-105">
                {{ __('ابدأ مجاناً اليوم') }}
                <span>←</span>
            </a>
        </div>
        <div class="absolute -top-32 -left-32 w-72 h-72 rounded-full bg-orange-500/20 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 w-96 h-96 rounded-full bg-orange-400/10 blur-3xl"></div>
    </div>
</section>
@endsection
