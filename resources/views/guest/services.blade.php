@extends('layouts.app')

@section('title', __('خدماتنا - Orbit'))
@section('meta_description', __('اكتشف خدمات Orbit المتكاملة لدعم رحلتك الدراسية، من التقديم على المنح حتى استخراج أوراقك الرسمية.'))

@section('content')
{{-- ========================= HERO ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-20 sm:py-24 px-6">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[26rem] w-[26rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto text-center" data-aos="fade-up">
        <span class="inline-flex items-center gap-2 bg-white/90 dark:bg-navy-900/90 border border-orange-100 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-full text-sm font-black shadow-sm mb-6">
            <span>✦</span>
            {{ __('خدمات Orbit') }}
        </span>

        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
            {{ __('خدماتنا') }}
            <span class="grad-text">{{ __('المميزة') }}</span>
        </h1>

        <p class="mt-6 text-base sm:text-lg leading-8 text-slate-500 dark:text-navy-300 max-w-2xl mx-auto">
            {{ __('اختر الخطة المناسبة لك واحصل على دعم شامل من البداية للنهاية في رحلتك الأكاديمية.') }}
        </p>

        <div class="flex flex-wrap gap-3 justify-center mt-8">
            <span class="inline-flex items-center gap-2 bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 text-emerald-600 dark:text-emerald-400 px-5 py-2.5 rounded-2xl font-black text-sm shadow-sm">
                <span class="w-5 h-5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center text-[11px]">✓</span>
                {{ __('مجاني بالكامل حالياً') }}
            </span>
            <span class="inline-flex items-center gap-2 bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-2xl font-black text-sm shadow-sm">
                <span class="w-5 h-5 rounded-full bg-orange-100 dark:bg-orange-500/20 flex items-center justify-center text-[11px]">✨</span>
                {{ __('مدعوم بالذكاء الاصطناعي') }}
            </span>
        </div>
    </div>
</section>

{{-- ========================= SERVICE CARDS ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24 -mt-6 sm:-mt-10 relative z-10 bg-slate-50/70 dark:bg-navy-900 pt-16">
    <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
        {{-- كارد الخدمة المجانية --}}
        <div data-aos="fade-up" class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-9 text-center flex flex-col shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
            <div class="w-16 h-16 rounded-2xl bg-orange-50 dark:bg-orange-500/10 flex items-center justify-center text-3xl mx-auto mb-6">🎓</div>
            <h2 class="text-2xl font-black text-slate-900 dark:text-navy-100 mb-3">{{ __('التقديم عبر Orbit') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 text-sm leading-7 max-w-sm mx-auto mb-6 flex-grow">
                {{ __('تصفح المنح المتاحة وقدم طلبك مباشرة، مع متابعة حالة طلبك ودعم فني على مدار الساعة.') }}
            </p>
            <div class="space-y-3 mb-8 text-right px-2">
                @foreach([
                    __('وصول فوري لجميع المنح'),
                    __('متابعة حالة الطلب خطوة بخطوة'),
                    __('دعم فني على مدار الساعة'),
                    __('بدون قيود أو اشتراكات'),
                ] as $point)
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span class="text-sm font-bold text-slate-600 dark:text-navy-300">{{ $point }}</span>
                </div>
                @endforeach
            </div>
            <a href="{{ route('guest.scholarships') }}" class="block w-full bg-orange-500 hover:bg-orange-600 text-white py-4 rounded-2xl font-black shadow-lg transition-all">
                {{ __('استكشف المنح المجانية') }}
            </a>
        </div>

        {{-- كارد خدمة استخراج الأوراق الرسمية --}}
        <div data-aos="fade-up" data-aos-delay="150" class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-9 text-center flex flex-col shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-navy-700 flex items-center justify-center text-3xl mx-auto mb-6">📜</div>
            <h2 class="text-2xl font-black text-slate-900 dark:text-navy-100 mb-3">{{ __('استخراج الأوراق الرسمية') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 text-sm leading-7 max-w-sm mx-auto mb-6 flex-grow">
                {{ __('نساعدك تستخرج أوراقك من الوزارات الفلسطينية (شهادة التوجيهي، عدم محكومية، تصديق شهادات وغيرها) نيابة عنك.') }}
            </p>
            <div class="space-y-3 mb-8 text-right px-2">
                @foreach([
                    __('متابعة الإجراءات نيابة عنك'),
                    __('مناسبة للطلاب خارج البلاد'),
                    __('تغطي أهم المستندات الرسمية'),
                    __('تواصل مباشر مع فريقنا'),
                ] as $point)
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span class="text-sm font-bold text-slate-600 dark:text-navy-300">{{ $point }}</span>
                </div>
                @endforeach
            </div>
            <a href="{{ route('guest.services.documents') }}" class="block w-full bg-slate-900 dark:bg-navy-700 hover:bg-slate-800 text-white py-4 rounded-2xl font-black shadow-lg transition-all">
                {{ __('اطلع على تفاصيل الخدمة') }}
            </a>
        </div>
    </div>
</section>

{{-- ========================= TESTIMONIALS ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-white dark:bg-navy-900">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-14">
            <span class="text-orange-500 font-black text-sm">{{ __('تجارب حقيقية') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('قصص نجاح طلابنا') }}</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @forelse($testimonials as $index => $testimonial)
            <article data-aos="fade-up" data-aos-delay="{{ $index * 120 }}" class="bg-slate-50/70 dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-7 hover:shadow-xl transition-all duration-300">
                <div class="flex items-center gap-4 mb-5">
                    <img src="{{ $testimonial->avatar ?? 'https://ui-avatars.com/api/?name=' . urlencode($testimonial->name) . '&background=f97316&color=fff&size=160' }}" class="w-14 h-14 rounded-2xl object-cover" alt="{{ $testimonial->name }}" loading="lazy">
                    <div>
                        <h4 class="font-black text-slate-900 dark:text-navy-100">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($testimonial->name) : $testimonial->name }}</h4>
                        <a href="{{ route('guest.scholarships', ['q' => $testimonial->university]) }}" class="text-xs text-orange-500 font-bold hover:underline">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($testimonial->university) : $testimonial->university }}</a>
                    </div>
                </div>
                <div class="text-amber-400 tracking-widest mb-4 text-sm">@for($i = 0; $i < $testimonial->rating; $i++)★@endfor</div>
                <p class="text-slate-600 dark:text-navy-300 leading-8 text-sm">“{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($testimonial->content) : $testimonial->content }}”</p>
            </article>
            @empty
            <div class="col-span-full text-center py-12">
                <span class="text-5xl block mb-4 opacity-40">💬</span>
                <h3 class="text-xl font-black text-slate-500 dark:text-navy-300">{{ __('لا توجد تجارب مشاركة حالياً') }}</h3>
            </div>
            @endforelse
        </div>
    </div>
</section>

{{-- ========================= CTA ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24">
    <div data-aos="zoom-in-up" class="max-w-6xl mx-auto rounded-[2.5rem] bg-gradient-to-l from-slate-950 via-slate-900 to-orange-950 px-7 sm:px-12 py-14 sm:py-16 text-center text-white relative overflow-hidden shadow-2xl">
        <div class="relative z-10 max-w-2xl mx-auto">
            <span class="inline-block bg-white/10 border border-white/10 px-4 py-2 rounded-full text-sm font-bold mb-5">{{ __('خطوتك الأولى تبدأ هنا') }}</span>
            <h2 class="text-3xl sm:text-5xl font-black leading-tight mb-5">{{ __('خطوتك الأولى نحو النجاح') }}</h2>
            <p class="text-white/70 text-base sm:text-lg leading-8 mb-9">{{ __('انضم لآلاف الطلاب الناجحين وابدأ رحلة الابتعاث اليوم.') }}</p>
            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-3 bg-orange-500 hover:bg-orange-400 text-white font-black px-10 py-4 rounded-2xl shadow-xl transition-all hover:scale-105">
                {{ __('سجل الآن مجاناً') }}
                <span>←</span>
            </a>
        </div>
        <div class="absolute -top-32 -left-32 w-72 h-72 rounded-full bg-orange-500/20 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 w-96 h-96 rounded-full bg-orange-400/10 blur-3xl"></div>
    </div>
</section>
@endsection
