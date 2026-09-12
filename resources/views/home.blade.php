@extends('layouts.app')

@section('content')
{{--
    Orbit Homepage - Arabic RTL Redesign
    ملاحظة: تم الحفاظ على البيانات الديناميكية الأصلية: الإحصائيات، الحملة، الفريق، قصص النجاح، والروابط.
--}}
<style>
    @keyframes orbit-float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    @keyframes pulse-orange {
        0% { box-shadow: 0 0 0 0 rgba(249, 115, 22, .28); }
        70% { box-shadow: 0 0 0 14px rgba(249, 115, 22, 0); }
        100% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0); }
    }
    .orbit-float { animation: orbit-float 5s ease-in-out infinite; }
    .btn-pulse { animation: pulse-orange 2.4s infinite; }
    .hero-grid {
        background-image: radial-gradient(rgba(249,115,22,.10) 1px, transparent 1px);
        background-size: 22px 22px;
    }
    .glass-card { background: rgba(255,255,255,.82); backdrop-filter: blur(14px); }
    @keyframes orbit-bubble {
        0%, 100% { transform: translate3d(0,0,0) rotate(0deg); }
        50% { transform: translate3d(0,-14px,0) rotate(2deg); }
    }
    .orbit-bubble { animation: orbit-bubble 6s ease-in-out infinite; }
    .orbit-bubble-delay-1 { animation-delay: -1.8s; }
    .orbit-bubble-delay-2 { animation-delay: -3.4s; }
    .orbit-bubble-delay-3 { animation-delay: -4.8s; }
</style>

@if(($setting->campaign_banner_enabled ?? true) && ($setting->campaign_banner_headline || $setting->campaign_banner_expired_title))
<script>
    function campaignBanner() {
        return {
            target: {{ $setting->campaign_banner_target_at ? "new Date('" . $setting->campaign_banner_target_at->toIso8601String() . "').getTime()" : 'null' }},
            days: 0, hours: 0, minutes: 0, seconds: 0,
            expired: {{ $setting->campaign_banner_target_at ? 'false' : 'true' }},
            timer: null,
            init() {
                if (!this.target) { this.expired = true; return; }
                this.tick();
                this.timer = setInterval(() => this.tick(), 1000);
            },
            tick() {
                const diff = this.target - Date.now();
                if (diff <= 0) {
                    this.expired = true;
                    clearInterval(this.timer);
                    return;
                }
                this.days = Math.floor(diff / 86400000);
                this.hours = Math.floor((diff % 86400000) / 3600000);
                this.minutes = Math.floor((diff % 3600000) / 60000);
                this.seconds = Math.floor((diff % 60000) / 1000);
            }
        };
    }
</script>
@endif

{{-- ========================= HERO ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[30rem] w-[30rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[34rem] w-[34rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    {{-- حاوية مشتركة: الصورة تمتد على طول عرض الصفحة بالكامل (desktop)، والنص/الشارات فوقها --}}
    <div class="relative">
        {{-- ارتفاع الصندوق = ارتفاع الشاشة ناقص ارتفاع الناف بار (76px)، عشان الهيرو كامل (الصورة + شريط الإحصائيات العائم فوقها) يبين بالكامل بأول شاشة بدون أي سكرول --}}
        <div class="hidden lg:block relative left-1/2 right-1/2 -mx-[50vw] w-screen h-[calc(100svh-76px)]">
            <img
                src="{{ asset('assets/images/orbit-home-hero.jpg') }}"
                alt="{{ __('طالب يستكشف مستقبله الدراسي عبر Orbit') }}"
                class="absolute inset-0 w-full h-full object-cover object-left {{ app()->getLocale() === 'en' ? 'scale-x-[-1]' : '' }}"
                loading="eager"
                decoding="async"
            >
            <div class="absolute inset-0 {{ app()->getLocale() === 'en' ? 'bg-[linear-gradient(to_left,transparent_70%,#fff7ed_98%)] dark:bg-[linear-gradient(to_left,transparent_70%,#080d17_98%)]' : 'bg-[linear-gradient(to_right,transparent_70%,#fff7ed_98%)] dark:bg-[linear-gradient(to_right,transparent_70%,#080d17_98%)]' }}"></div>

            {{-- الأرقام فوق الكروت البيضا المرسومة أصلاً جوا الصورة نفسها (تحت
                 كل أيقونة) - المواقع نسبة مئوية من أبعاد الصورة الطبيعية،
                 مضبوطة يدوياً على صورة orbit-home-hero.jpg الحالية. المساحة
                 تحت الأيقونة جوا الكرت ضيقة، لهيك النص صغير ومتلاصق (leading-none
                 بدون مسافة) وملتصق بأسفل الأيقونة مباشرة عشان ما يطلع برا الكرت.
                 لو تغيّرت الصورة لازم تتحدّث هاي المواقع من جديد. --}}
            <div class="absolute pointer-events-none text-center leading-none" style="left:{{ app()->getLocale() === 'en' ? '91.7%' : '8.3%' }}; top:25.5%; transform:translate(-50%,0);">
                <div class="text-sm xl:text-base font-black text-slate-800 leading-none">{{ $stats['scholarships'] > 1000 ? '+' . number_format($stats['scholarships']) : $stats['scholarships'] }}</div>
                <div class="text-[8px] xl:text-[9px] font-bold text-slate-500 leading-none mt-0.5 whitespace-nowrap">{{ __('منحة متاحة') }}</div>
            </div>
            <div class="absolute pointer-events-none text-center leading-none" style="left:{{ app()->getLocale() === 'en' ? '91.9%' : '8.1%' }}; top:52.8%; transform:translate(-50%,0);">
                <div class="text-sm xl:text-base font-black text-slate-800 leading-none">{{ $stats['students'] > 1000 ? '+' . number_format($stats['students']) : $stats['students'] }}</div>
                <div class="text-[8px] xl:text-[9px] font-bold text-slate-500 leading-none mt-0.5 whitespace-nowrap">{{ __('طالب استفادوا') }}</div>
            </div>
            <div class="absolute pointer-events-none text-center leading-none" style="left:{{ app()->getLocale() === 'en' ? '60.5%' : '39.5%' }}; top:27%; transform:translate(-50%,0);">
                <div class="text-sm xl:text-base font-black text-slate-800 leading-none">{{ $stats['universities'] > 1000 ? '+' . number_format($stats['universities']) : $stats['universities'] }}</div>
                <div class="text-[8px] xl:text-[9px] font-bold text-slate-500 leading-none mt-0.5 whitespace-nowrap">{{ __('جامعة') }}</div>
            </div>
            <div class="absolute pointer-events-none text-center leading-none" style="left:{{ app()->getLocale() === 'en' ? '59.8%' : '40.2%' }}; top:52.5%; transform:translate(-50%,0);">
                <div class="text-sm xl:text-base font-black text-slate-800 leading-none">{{ $stats['countries'] }}+</div>
                <div class="text-[8px] xl:text-[9px] font-bold text-slate-500 leading-none mt-0.5 whitespace-nowrap">{{ __('دولة') }}</div>
            </div>
        </div>

    <div class="relative z-10 w-full max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 pt-8 lg:pt-0 pb-8 lg:pb-0 lg:absolute lg:inset-0 lg:flex lg:items-start">
        <div class="relative grid lg:grid-cols-[.82fr_1.18fr] gap-8 lg:gap-8 xl:gap-12 items-start lg:pt-14 xl:pt-16 w-full">

            <div data-aos="fade-up" data-aos-duration="900" class="relative z-10 {{ app()->getLocale() === 'en' ? 'text-left' : 'text-right' }} order-1">
                <span class="inline-flex items-center gap-2 bg-white/90 dark:bg-navy-900/90 border border-orange-100 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-full text-sm font-black shadow-sm mb-4 lg:mb-3">
                    <span>✦</span>
                    {{ __('منصة ذكية للمنح الدراسية') }}
                </span>

                <h1 class="text-4xl sm:text-5xl lg:text-[2.05rem] xl:text-[2.4rem] font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
                    {{ __('اكتشف مستقبلك') }}
                    <span class="block grad-text mt-2">{{ __('مع Orbit') }}</span>
                </h1>

                <p class="mt-4 lg:mt-3 text-base sm:text-lg lg:text-base xl:text-lg lg:leading-7 leading-8 text-slate-500 dark:text-navy-300 max-w-2xl">
                    {{ __('اكتشف آلاف المنح الدراسية المتاحة حول العالم، قدّم طلباتك بسهولة مع خدماتنا المتخصصة ومساعد الذكاء الاصطناعي.') }}
                </p>

                <div class="flex flex-wrap gap-3 lg:gap-2.5 mt-6 lg:mt-4">
                    <a href="{{ route('guest.scholarships') }}" class="btn-pulse inline-flex items-center justify-center gap-3 bg-orange-500 hover:bg-orange-600 text-white px-8 py-4 lg:px-6 lg:py-3 rounded-2xl font-black shadow-xl transition-all duration-300 hover:-translate-y-1">
                        {{ __('استكشف المنح') }}
                        <span class="text-xl">←</span>
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 hover:border-orange-200 hover:bg-orange-50/50 text-slate-800 dark:text-navy-100 px-8 py-4 lg:px-6 lg:py-3 rounded-2xl font-black shadow-sm transition-all duration-300">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-7a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        {{ __('ابدأ الآن مجاناً') }}
                    </a>
                </div>

                <div class="flex flex-wrap gap-x-6 lg:gap-x-4 gap-y-2 mt-6 lg:mt-3">
                    <div class="flex items-center gap-2 lg:gap-1.5 text-sm lg:text-xs font-bold text-slate-600 dark:text-navy-300">
                        <span class="w-9 h-9 lg:w-7 lg:h-7 rounded-xl bg-white dark:bg-navy-900 border border-slate-100 dark:border-navy-700 shadow-sm flex items-center justify-center text-emerald-500 shrink-0">
                            <svg class="w-4 h-4 lg:w-3.5 lg:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75 11.25 15 15 9.75M21 12c0 4.556-3.04 8.32-7.19 9.516a1.5 1.5 0 01-1.62 0C7.04 20.32 4 16.556 4 12V6.75a1.5 1.5 0 01.9-1.373l6.75-2.917a1.5 1.5 0 011.2 0l6.75 2.917A1.5 1.5 0 0121 6.75V12z"/></svg>
                        </span>
                        {{ __('آمن وموثوق') }}
                    </div>
                    <div class="flex items-center gap-2 lg:gap-1.5 text-sm lg:text-xs font-bold text-slate-600 dark:text-navy-300">
                        <span class="w-9 h-9 lg:w-7 lg:h-7 rounded-xl bg-white dark:bg-navy-900 border border-slate-100 dark:border-navy-700 shadow-sm flex items-center justify-center text-orange-500 shrink-0">
                            <svg class="w-4 h-4 lg:w-3.5 lg:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-9-9.75h19.5A1.5 1.5 0 0121.75 8.25v9a1.5 1.5 0 01-1.5 1.5H3.75a1.5 1.5 0 01-1.5-1.5v-9a1.5 1.5 0 011.5-1.5z"/></svg>
                        </span>
                        {{ __('لا حاجة لبطاقة ائتمان') }}
                    </div>
                    <div class="flex items-center gap-2 lg:gap-1.5 text-sm lg:text-xs font-bold text-slate-600 dark:text-navy-300">
                        <span class="w-9 h-9 lg:w-7 lg:h-7 rounded-xl bg-white dark:bg-navy-900 border border-slate-100 dark:border-navy-700 shadow-sm flex items-center justify-center text-sky-500 shrink-0">
                            <svg class="w-4 h-4 lg:w-3.5 lg:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        </span>
                        {{ __('مجاناً للبحث') }}
                    </div>
                </div>
            </div>

            <div data-aos="fade-right" data-aos-duration="1100" class="relative z-10 order-2 self-stretch lg:h-[calc(100svh-77px)]">
                {{-- على الجوال/التابلت: صورة عمودية مخصصة (1122×1402 ≈ 4:5) داخل بطاقة مدورة، وارتفاع الكرت تابع لنسبة الصورة نفسها عشان تظهر كاملة بدون أي قص. على اللابتوب: الصورة العريضة صارت خلفية كاملة للقسم (فوق)، وهاد العمود بيضل فاضي بس لترتيب الشارات فوقه --}}
                <div class="lg:hidden relative w-full aspect-[1122/1402] rounded-[2rem] overflow-hidden shadow-[0_35px_90px_-30px_rgba(15,23,42,.35)]">
                    <img
                        src="{{ asset('assets/images/orbit-home-hero-mobile.webp') }}"
                        alt="{{ __('طالب يستكشف مستقبله الدراسي عبر Orbit') }}"
                        class="w-full h-full object-cover block {{ app()->getLocale() === 'en' ? 'scale-x-[-1]' : '' }}"
                        loading="eager"
                        decoding="async"
                    >
                    <div class="absolute inset-0 pointer-events-none bg-gradient-to-t from-white/10 via-transparent to-transparent dark:from-navy-950/20"></div>
                </div>
            </div>
        </div>

        {{-- ===== شريط الثقة الاجتماعي - جزء من قسم الهيرو نفسه: زجاجي شفاف
             وعائم فوق نهاية صورة الهيرو على اللابتوب (بيبين مباشرة بأول
             شاشة بدون سكرول)، وبالوضع الطبيعي تحت المحتوى على الجوال ===== --}}
        <div class="relative z-20 w-full lg:absolute lg:inset-x-0 lg:bottom-6 px-5 sm:px-6 lg:px-8 mt-8 lg:mt-0">
            <div class="max-w-7xl mx-auto bg-white/70 dark:bg-navy-900/75 border border-white/70 dark:border-navy-700/70 rounded-3xl shadow-[0_20px_60px_-20px_rgba(15,23,42,.35)] backdrop-blur-xl px-6 sm:px-8 py-4 lg:py-3">
                <div class="flex flex-wrap items-center justify-between gap-6">
                    <div class="flex items-center -space-x-3 rtl:space-x-reverse">
                        @php
                            $heroAvatarSeeds = ['ahmad','sara','yousef','lina','omar'];
                        @endphp
                        @foreach($heroAvatarSeeds as $i => $seedName)
                            @php
                                $avatarFile = 'assets/images/avatars/student-' . ($i + 1) . '.jpg';
                                $avatarSrc = file_exists(public_path($avatarFile))
                                    ? asset($avatarFile)
                                    : "https://api.dicebear.com/9.x/personas/png?seed={$seedName}&size=80&backgroundColor=fdedd4,ffe4c4,ffd9b3";
                            @endphp
                            <img src="{{ $avatarSrc }}" alt=""
                                 class="w-10 h-10 rounded-full ring-2 ring-white dark:ring-navy-900 object-cover bg-orange-50">
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-x-10 gap-y-4 text-center">
                        <div>
                            <div class="font-black text-lg text-slate-900 dark:text-navy-100">{{ $stats['students'] > 1000 ? '+' . number_format($stats['students']) : $stats['students'] }}</div>
                            <div class="text-xs text-slate-500 dark:text-navy-300 mt-0.5">{{ __('طالب حصلوا على منح') }}</div>
                        </div>
                        <div class="w-px h-8 bg-slate-300/60 dark:bg-navy-600 hidden sm:block"></div>
                        <div>
                            <div class="font-black text-lg text-slate-900 dark:text-navy-100 flex items-center justify-center gap-1.5">
                                {{ $stats['avgRating'] ? number_format($stats['avgRating'], 1) : '4.9' }}/5
                                <span class="text-amber-500 text-sm">★★★★★</span>
                            </div>
                            <div class="text-xs text-slate-500 dark:text-navy-300 mt-0.5">{{ __('تقييم المستخدمين') }}</div>
                        </div>
                        <div class="w-px h-8 bg-slate-300/60 dark:bg-navy-600 hidden sm:block"></div>
                        <div>
                            <div class="font-black text-lg text-slate-900 dark:text-navy-100">{{ $stats['countries'] }}+</div>
                            <div class="text-xs text-slate-500 dark:text-navy-300 mt-0.5">{{ __('دولة حول العالم') }}</div>
                        </div>
                        <div class="w-px h-8 bg-slate-300/60 dark:bg-navy-600 hidden sm:block"></div>
                        <div>
                            <div class="font-black text-lg text-slate-900 dark:text-navy-100">{{ $stats['scholarships'] > 1000 ? '+' . number_format($stats['scholarships']) : $stats['scholarships'] }}</div>
                            <div class="text-xs text-slate-500 dark:text-navy-300 mt-0.5">{{ __('منحة دراسية متاحة') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
</section>

{{-- ========================= CAMPAIGN ========================= --}}
@if(($setting->campaign_banner_enabled ?? true) && ($setting->campaign_banner_headline || $setting->campaign_banner_expired_title))
@php
    $campaignButtonUrl = $setting->campaign_banner_button_url ?: route('register', $setting->campaign_banner_xp_gift ? ['campaign_gift' => 1] : []);
@endphp
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pt-12">
    <div x-data="campaignBanner()" class="max-w-6xl mx-auto">
        @if($setting->campaign_banner_target_at)
        <template x-if="!expired">
            <div class="rounded-3xl bg-gradient-to-l from-orange-50 to-white border border-orange-100 p-6 sm:p-8 text-center shadow-sm">
                <span class="inline-block bg-orange-100 text-orange-600 px-5 py-2 rounded-full text-sm font-black mb-4">🎓 {{ $setting->campaign_banner_headline }}</span>
                <p class="text-slate-500 text-sm mb-6">{{ __('الوقت المتبقي حتى الإعلان') }}</p>
                <div class="flex justify-center gap-2 sm:gap-4">
                    @foreach([['days',__('يوم')],['hours',__('ساعة')],['minutes',__('دقيقة')],['seconds',__('ثانية')]] as $unit)
                    <div class="bg-white border border-orange-100 rounded-2xl px-3 sm:px-5 py-3 min-w-[65px] sm:min-w-[82px] shadow-sm">
                        <div class="text-2xl sm:text-3xl font-black grad-text" x-text="{{ $unit[0] === 'days' ? $unit[0] : 'String(' . $unit[0] . ').padStart(2,\'0\')' }}"></div>
                        <div class="text-[10px] sm:text-xs text-slate-400 font-bold mt-1">{{ __($unit[1]) }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </template>
        @endif
        <template x-if="expired">
            <div class="rounded-3xl bg-gradient-to-l from-orange-50 to-white border border-orange-100 p-7 sm:p-10 text-center shadow-sm">
                @if($setting->campaign_banner_expired_title)
                    <div class="text-4xl mb-3">🎉</div>
                    <h2 class="font-black text-xl sm:text-2xl text-slate-900 dark:text-navy-100">{{ $setting->campaign_banner_expired_title }}</h2>
                @endif
                @if($setting->campaign_banner_expired_text)
                    <p class="text-slate-500 mt-2 mb-6 max-w-xl mx-auto">{{ $setting->campaign_banner_expired_text }}</p>
                @endif
                @if($setting->campaign_banner_button_text)
                    <a href="{{ $campaignButtonUrl }}" class="inline-block bg-orange-500 hover:bg-orange-600 text-white px-8 py-3.5 rounded-2xl font-black shadow-lg transition">{{ $setting->campaign_banner_button_text }}</a>
                @endif
            </div>
        </template>
    </div>
</section>
@endif

{{-- ========================= WHY ORBIT ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-slate-50/70 dark:bg-navy-900">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-12">
            <span class="text-orange-500 font-black text-base">{{ __('لماذا Orbit؟') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('كل ما تحتاجه للوصول إلى منحتك') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 mt-4 max-w-2xl mx-auto">{{ __('من البحث عن الفرصة المناسبة حتى متابعة رحلتك، صممنا Orbit لتكون تجربتك أبسط وأوضح.') }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach([
                ['icon'=>'sparkles','title'=>__('مساعد ذكي'),'text'=>__('تقنية الذكاء الاصطناعي تساعدك في العثور على المنح الأنسب لملفك.')],
                ['icon'=>'target','title'=>__('تطابق عالي'),'text'=>__('اكتشف فرصاً تتوافق مع تخصصك ودولتك ومستواك الأكاديمي.')],
                ['icon'=>'checklist','title'=>__('إجراءات سهلة'),'text'=>__('نظم خطوات التقديم وتابع ما تحتاج إليه من مكان واحد.')],
                ['icon'=>'support','title'=>__('دعم متواصل'),'text'=>__('تجربة واضحة ودعم يساعدك في كل مرحلة من رحلتك.')]
            ] as $index => $feature)
            <div data-aos="fade-up" data-aos-delay="{{ $index * 100 }}" class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-7 hover:-translate-y-2 hover:shadow-xl transition-all duration-300">
                <div class="w-14 h-14 rounded-2xl bg-orange-50 flex items-center justify-center text-orange-500 mb-5">
                    @switch($feature['icon'])
                        @case('sparkles')
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z"/></svg>
                            @break
                        @case('target')
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.25" stroke-width="1.7"/><circle cx="12" cy="12" r="4.5" stroke-width="1.7"/><circle cx="12" cy="12" r="1" fill="currentColor" stroke="none"/></svg>
                            @break
                        @case('checklist')
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            @break
                        @case('support')
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8.25 10.5h7.5m-7.5 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/></svg>
                    @endswitch
                </div>
                <h3 class="font-black text-lg text-slate-900 dark:text-navy-100 mb-3">{{ $feature['title'] }}</h3>
                <p class="text-sm leading-7 text-slate-500 dark:text-navy-300">{{ $feature['text'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ========================= HOW IT WORKS ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-white dark:bg-navy-900">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-14">
            <span class="text-orange-500 font-black text-base">{{ __('بكل بساطة') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('كيف تعمل Orbit؟') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 mt-4">{{ __('ثلاث خطوات بسيطة تقربك من حلمك الدراسي.') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 relative">
            <div class="hidden md:block absolute top-16 left-[18%] right-[18%] border-t-2 border-dashed border-orange-100"></div>
            @foreach([
                ['1',__('ابحث عن المنحة المثالية'),__('استخدم البحث والفلاتر للوصول إلى الفرص المناسبة لتخصصك ودولتك.')],
                ['2',__('جهز طلبك بسهولة'),__('استفد من أدوات Orbit والمساعد الذكي لتنظيم خطوات التقديم.')],
                ['3',__('تابع تقدمك'),__('احتفظ بفرصك وتابع رحلتك وطلباتك من خلال حسابك الشخصي.')]
            ] as $index => $step)
            <div data-aos="fade-up" data-aos-delay="{{ $index * 150 }}" class="relative z-10 bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-8 text-center shadow-sm hover:shadow-xl transition-all duration-300">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-orange-500 text-white flex items-center justify-center text-xl font-black shadow-lg shadow-orange-100 mb-6">{{ $step[0] }}</div>
                <h3 class="font-black text-xl text-slate-900 dark:text-navy-100 mb-3">{{ $step[1] }}</h3>
                <p class="text-sm leading-7 text-slate-500 dark:text-navy-300">{{ $step[2] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ========================= TEAM ========================= --}}
<section id="team" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-slate-50 dark:bg-navy-900 scroll-mt-20">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-14">
            <span class="text-orange-500 font-black text-base">{{ __('فريق Orbit') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('الأشخاص وراء المنصة') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 mt-4 max-w-xl mx-auto">{{ __('فريق يعمل على تقديم تجربة أفضل للطلاب ومساعدتهم في الوصول إلى الفرص التعليمية.') }}</p>
        </div>

        @php
            $roleLabels = [
                'super_admin' => __('مؤسس ومدير تنفيذي'),
                'scholarship_admin' => __('خبير منح دراسية'),
                'support_admin' => __('مدير دعم فني'),
            ];
            $roleColors = [
                'super_admin' => 'from-orange-600 to-orange-400',
                'scholarship_admin' => 'from-emerald-500 to-green-500',
                'support_admin' => 'from-sky-500 to-cyan-500',
            ];
            $roleBios = [
                'super_admin' => __('يقود المنصة نحو تمكين الطلاب من تحقيق أحلامهم الدراسية حول العالم.'),
                'scholarship_admin' => __('خبير في مجال المنح الدولية وشراكات الجامعات العالمية ودعم الطلاب.'),
                'support_admin' => __('مختص في تطوير حلول الدعم الفني وتحسين تجربة المستخدم على المنصة.'),
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-6xl mx-auto">
            @foreach($teamMembers as $member)
            <div data-aos="fade-up" class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-8 text-center hover:-translate-y-2 hover:shadow-xl transition-all duration-300">
                @if($member->avatar)
                    <img src="{{ $member->avatar }}" alt="{{ $member->name }}" loading="lazy" class="w-24 h-24 rounded-full object-cover shadow-lg mx-auto mb-5 ring-4 ring-orange-50">
                @else
                    <div class="w-24 h-24 bg-gradient-to-br {{ $roleColors[$member->role] ?? 'from-orange-600 to-orange-400' }} rounded-full flex items-center justify-center text-white font-black text-3xl shadow-lg mx-auto mb-5 ring-4 ring-orange-50">
                        {{ mb_substr($member->name, 0, 1) }}
                    </div>
                @endif
                <h4 class="font-black text-xl text-slate-900 dark:text-navy-100">{{ $member->name }}</h4>
                <p class="text-orange-500 font-black text-sm mt-1 mb-3">{{ $member->job_title ?: ($roleLabels[$member->role] ?? __('عضو فريق')) }}</p>
                <p class="text-slate-500 dark:text-navy-300 text-sm leading-7">{{ $member->team_bio ?: ($roleBios[$member->role] ?? __('خبير في إدارة المنح الدراسية ودعم الطلاب لتحقيق طموحاتهم الأكاديمية.')) }}</p>

                @php
                    $memberSocials = [
                        'instagram_url' => ['label' => __('انستقرام'), 'path' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.28-.072-1.689-.072-4.948 0-3.259.014-3.668.072-4.948.2-4.358 2.618-6.78 6.98-6.98C8.332.014 8.741 0 12 0zM12 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324z'],
                        'facebook_url' => ['label' => __('فيسبوك'), 'path' => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103v3.325a8.623 8.623 0 00-.653-.036h-.733c-.707 0-1.259.096-1.675.309-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.628-5.373-12-12-12s-12 5.372-12 12c0 5.628 3.874 10.35 9.101 11.647z'],
                        'telegram_url' => ['label' => __('تيليجرام'), 'path' => 'M23.91 3.79L20.3 20.84c-.25 1.21-.98 1.5-1.99.94l-5.5-4.07-2.66 2.57c-.3.3-.55.55-1.1.55l.4-5.56 10.1-9.15c.44-.39-.1-.6-.68-.22L7.72 13.62l-5.44-1.7c-1.18-.37-1.2-1.18.26-1.75L22.46 2.1c.99-.36 1.85.24 1.45 1.7z'],
                        'twitter_url' => ['label' => __('إكس'), 'path' => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z'],
                        'linkedin_url' => ['label' => __('لينكدإن'), 'path' => 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 11-2.063-2.065 2.064 2.064 0 012.063 2.065z'],
                        'whatsapp_url' => ['label' => __('واتساب'), 'path' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347zM12.05 0h-.104C5.454 0 .151 5.304.15 11.813c0 2.086.545 4.122 1.578 5.913L.057 24l6.425-1.687a11.86 11.86 0 005.462 1.393h.005c6.494 0 11.797-5.304 11.8-11.814 0-3.156-1.229-6.122-3.462-8.354A11.729 11.729 0 0012.05 0z'],
                    ];
                @endphp
                @if(collect($memberSocials)->keys()->contains(fn ($key) => !empty($member->$key)))
                    <div class="flex justify-center gap-2.5 mt-5 pt-5 border-t border-slate-100 dark:border-navy-700">
                        @foreach($memberSocials as $key => $social)
                            @if($member->$key)
                                <a href="{{ $member->$key }}" target="_blank" rel="noopener" title="{{ $social['label'] }}" class="w-9 h-9 rounded-xl bg-slate-50 dark:bg-navy-900 text-slate-400 hover:bg-orange-500 hover:text-white flex items-center justify-center transition-all">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $social['path'] }}"/></svg>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ========================= SUCCESS STORIES ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="py-24 px-6 bg-white dark:bg-navy-900" x-data="{ activeStory: 0 }">
    <div class="max-w-7xl mx-auto">
        <div class="text-center mb-14">
            <span class="text-orange-500 font-black text-base">{{ __('تجارب حقيقية') }}</span>
            <h2 data-aos="fade-up" class="text-3xl sm:text-4xl font-black text-slate-900 dark:text-navy-100 mt-3">{{ __('قصص نجاح طلابنا') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 mt-4">{{ __('طلاب حققوا أحلامهم وانطلقوا نحو العالمية') }}</p>
        </div>

        <div class="relative">
            @forelse($testimonials as $index => $testimonial)
            <article x-show="activeStory === {{ $index }}" x-cloak x-transition.opacity class="max-w-3xl mx-auto bg-slate-50/70 dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-7 shadow-sm">
                <div class="flex items-center gap-4 mb-5">
                    <img src="{{ $testimonial->avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($testimonial->name) . '&background=f97316&color=fff&size=160' }}" class="w-14 h-14 rounded-2xl object-cover" alt="{{ $testimonial->name }}" loading="lazy">
                    <div>
                        <h4 class="font-black text-slate-900 dark:text-navy-100">{{ $testimonial->name }}</h4>
                        @if($testimonial->university_url)
                            <a href="{{ $testimonial->university_url }}" target="_blank" rel="noopener noreferrer" class="text-xs text-orange-500 font-bold hover:underline">{{ $testimonial->university }} ↗</a>
                        @else
                            <span class="text-xs text-orange-500 font-bold">{{ $testimonial->university }}</span>
                        @endif
                    </div>
                </div>
                <div class="text-amber-400 tracking-widest mb-4 text-sm">@for($i = 0; $i < $testimonial->rating; $i++)★@endfor</div>
                <p class="text-slate-600 dark:text-navy-300 leading-8 text-sm">“{{ $testimonial->content }}”</p>
            </article>
            @empty
            <div class="col-span-full text-center py-12">
                <span class="text-5xl block mb-4 opacity-40">💬</span>
                <h3 class="text-xl font-black text-slate-500 dark:text-navy-300">{{ __('لا توجد تجارب مشاركة حالياً') }}</h3>
            </div>
            @endforelse
        </div>
        @if($testimonials->count() > 1)<div class="flex justify-center flex-wrap gap-2 mt-7" aria-label="{{ __('التنقل بين قصص النجاح') }}">@foreach($testimonials as $index => $testimonial)<button type="button" @click="activeStory = {{ $index }}" :class="activeStory === {{ $index }} ? 'w-8 bg-orange-500' : 'w-2.5 bg-orange-200 hover:bg-orange-300'" class="h-2.5 rounded-full transition-all" aria-label="{{ __('قصة') }} {{ $index + 1 }}"></button>@endforeach</div>@endif
    </div>
</section>

{{-- ========================= CTA ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24">
    <div data-aos="zoom-in-up" class="max-w-6xl mx-auto rounded-[2.5rem] bg-gradient-to-l from-slate-950 via-slate-900 to-orange-950 px-7 sm:px-12 py-14 sm:py-16 text-center text-white relative overflow-hidden shadow-2xl">
        <div class="relative z-10 max-w-2xl mx-auto">
            <span class="inline-block bg-white/10 border border-white/10 px-4 py-2 rounded-full text-sm font-bold mb-5">{{ __('خطوتك الأولى تبدأ هنا') }}</span>
            <h2 class="text-3xl sm:text-5xl font-black leading-tight mb-5">{{ __('جاهز لبدء رحلتك؟') }}</h2>
            <p class="text-white/70 text-base sm:text-lg leading-8 mb-9">{{ __('انضم إلى الطلاب الذين يستخدمون Orbit لاكتشاف فرصهم الدراسية حول العالم.') }}</p>
            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-3 bg-orange-500 hover:bg-orange-400 text-white font-black px-10 py-4 rounded-2xl shadow-xl transition-all hover:scale-105">
                {{ __('ابدأ الآن مجاناً') }}
                <span>←</span>
            </a>
        </div>
        <div class="absolute -top-32 -left-32 w-72 h-72 rounded-full bg-orange-500/20 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-24 w-96 h-96 rounded-full bg-orange-400/10 blur-3xl"></div>
    </div>
</section>

@endsection
