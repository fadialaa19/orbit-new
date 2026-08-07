@extends('layouts.app')

@section('content')
<style>
    /* لمسة إضافية للزر لجذب الانتباه */
    @keyframes pulse-gold {
        0% { box-shadow: 0 0 0 0 rgba(219, 138, 71, 0.7); }
        70% { box-shadow: 0 0 0 15px rgba(219, 138, 71, 0); }
        100% { box-shadow: 0 0 0 0 rgba(219, 138, 71, 0); }
    }
    .btn-pulse { animation: pulse-gold 2s infinite; }
</style>

@if($setting->campaign_banner_headline || $setting->campaign_banner_expired_title)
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

<section class="pt-8 pb-20 px-8 max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-16 items-center overflow-hidden">
    <div data-aos="fade-left" data-aos-duration="1200">
        <span class="bg-gold-100 text-gold-600 px-5 py-2 rounded-full text-sm font-bold border border-gold-100 inline-block mb-6">
            ✨ {{ __('مدعوم بالذكاء الاصطناعي') }}
        </span>
        <h1 class="text-6xl font-extrabold mt-2 leading-[1.2] text-slate-900 dark:text-navy-100">
            {{ __('ابدأ رحلتك') }} <span class="grad-text">{{ __('الدراسية') }}</span> <br> {{ __('نحو العالم') }}
        </h1>
        <p class="text-gray-500 dark:text-navy-300 mt-8 text-xl leading-relaxed max-w-lg">
            {{ __('اكتشف آلاف المنح الدراسية المتاحة حول العالم وقدم طلباتك بسهولة مع خدماتنا المتخصصة.') }}
        </p>
        <div class="flex flex-wrap gap-5 mt-12">
            <a href="{{ route('guest.scholarships') }}" class="bg-gold-600 text-white px-10 py-4 rounded-2xl shadow-xl flex items-center gap-3 hover:bg-gold-700 transition-all duration-300 transform hover:-translate-y-1 btn-pulse">
                <span class="font-bold">{{ __('استكشف المنح') }}</span>
                <span class="text-xl">{{ app()->getLocale() === 'en' ? '→' : '←' }}</span>
            </a>
            <a href="{{ route('register') }}" class="border-2 border-slate-200 dark:border-navy-700 px-10 py-4 rounded-2xl font-bold text-slate-700 dark:text-navy-100 hover:bg-slate-50 dark:hover:bg-navy-800 transition-all duration-300">
                {{ __('ابدأ الآن مجاناً') }}
            </a>
        </div>
    </div>

    <div class="relative py-10">
        {{-- إطار مرجعي بنفس عرض الفيديو بالضبط، حتى تتموضع الكاردات العائمة
             بالنسبة لحواف الفيديو نفسه وليس بالنسبة لعرض العمود الأوسع -
             هيك ما بتنكسر وتتراكب فوق الفيديو لما يضيق العمود بمقاسات الشاشة المتوسطة. --}}
        <div class="relative max-w-[220px] mx-auto">
            {{-- توهج خفيف خلف الإطار بنفس الألوان الذهبية الدافئة لإضاءة الفيديو --}}
            <div class="absolute -inset-6 bg-gradient-to-br from-gold-300/40 via-gold-200/25 to-transparent blur-2xl rounded-full pointer-events-none"></div>

            <div role="img" aria-label="{{ __('مساعد أوربيت الذكي') }}" class="relative z-10 rounded-[2rem] overflow-hidden shadow-[0_25px_60px_-15px_rgba(219,138,71,0.4)] transition-transform duration-700 hover:rotate-2 group">
                <video id="orbitMascotVideo" autoplay muted loop playsinline disablepictureinpicture controlslist="nodownload noplaybackrate nofullscreen" oncontextmenu="return false" class="w-full h-auto block transition-all duration-500 group-hover:scale-[1.02]">
                    <source src="{{ asset('assets/videos/orbit-ai-mascot.mp4') }}" type="video/mp4">
                </video>
            </div>

            <div class="absolute top-2 right-2 sm:right-auto sm:left-0 sm:-translate-x-[calc(100%+14px)] bg-white dark:bg-navy-800 p-3 sm:p-4 rounded-3xl shadow-2xl border border-gold-100 flex items-center gap-2.5 sm:gap-3 z-20">
                <div class="w-8 h-8 sm:w-10 sm:h-10 bg-gold-600 rounded-xl flex items-center justify-center text-white font-bold text-xs sm:text-sm shrink-0">95%</div>
                <div>
                    <p class="text-[8px] sm:text-[9px] text-gray-400 dark:text-navy-300 font-black uppercase tracking-wider text-right">{{ __('نسبة التطابق') }}</p>
                    <p class="text-[11px] sm:text-xs font-bold text-slate-800 dark:text-navy-100">{{ __('ذكاء اصطناعي') }}</p>
                </div>
            </div>

            <div class="absolute bottom-2 left-2 sm:left-auto sm:right-0 sm:translate-x-[calc(100%+14px)] bg-white dark:bg-navy-800 p-3 sm:p-4 rounded-3xl shadow-2xl border border-navy-100 flex items-center gap-2.5 sm:gap-3 z-20 max-w-[200px] sm:max-w-[180px]">
                <div class="w-8 h-8 sm:w-10 sm:h-10 bg-navy-900 rounded-xl flex items-center justify-center text-white shrink-0">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                </div>
                <div>
                    <p class="text-[11px] sm:text-xs font-black text-slate-800 dark:text-navy-100">{{ __('الأستاذة نور') }}</p>
                    <p class="text-[8px] sm:text-[9px] text-gray-400 dark:text-navy-300">{{ __('مستشارة ذكاء اصطناعي ٢٤/٧') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>

@if($setting->campaign_banner_headline || $setting->campaign_banner_expired_title)
@php
    $campaignButtonUrl = $setting->campaign_banner_button_url
        ?: route('register', $setting->campaign_banner_xp_gift ? ['campaign_gift' => 1] : []);
@endphp
<div x-data="campaignBanner()" class="max-w-7xl mx-auto px-8 -mt-4 mb-4 relative z-10">
    @if($setting->campaign_banner_target_at)
    <template x-if="!expired">
        <div class="bg-white dark:bg-navy-900 border-2 border-gold-100 rounded-[2rem] p-6 sm:p-8 text-center shadow-sm" data-aos="fade-up">
            <span class="bg-gold-100 text-gold-600 px-5 py-2 rounded-full text-sm font-bold border border-gold-100 inline-block mb-4">
                🎓 {{ $setting->campaign_banner_headline }}
            </span>
            <p class="text-gray-500 dark:text-navy-300 text-sm mb-6">{{ __('عد تنازلي للحظة الإعلان') }}</p>
            <div class="flex justify-center gap-3 sm:gap-6">
                <div class="bg-gold-50 border border-gold-100 rounded-2xl px-3 sm:px-5 py-3 min-w-[64px] sm:min-w-[80px]">
                    <div class="text-2xl sm:text-3xl font-black grad-text" x-text="days"></div>
                    <div class="text-[10px] sm:text-xs text-gray-400 dark:text-navy-300 font-bold mt-1">{{ __('يوم') }}</div>
                </div>
                <div class="bg-gold-50 border border-gold-100 rounded-2xl px-3 sm:px-5 py-3 min-w-[64px] sm:min-w-[80px]">
                    <div class="text-2xl sm:text-3xl font-black grad-text" x-text="String(hours).padStart(2,'0')"></div>
                    <div class="text-[10px] sm:text-xs text-gray-400 dark:text-navy-300 font-bold mt-1">{{ __('ساعة') }}</div>
                </div>
                <div class="bg-gold-50 border border-gold-100 rounded-2xl px-3 sm:px-5 py-3 min-w-[64px] sm:min-w-[80px]">
                    <div class="text-2xl sm:text-3xl font-black grad-text" x-text="String(minutes).padStart(2,'0')"></div>
                    <div class="text-[10px] sm:text-xs text-gray-400 dark:text-navy-300 font-bold mt-1">{{ __('دقيقة') }}</div>
                </div>
                <div class="bg-gold-50 border border-gold-100 rounded-2xl px-3 sm:px-5 py-3 min-w-[64px] sm:min-w-[80px]">
                    <div class="text-2xl sm:text-3xl font-black grad-text" x-text="String(seconds).padStart(2,'0')"></div>
                    <div class="text-[10px] sm:text-xs text-gray-400 dark:text-navy-300 font-bold mt-1">{{ __('ثانية') }}</div>
                </div>
            </div>
        </div>
    </template>
    @endif
    <template x-if="expired">
        <div class="bg-white dark:bg-navy-900 border-2 border-gold-100 rounded-[2rem] p-6 sm:p-10 text-center shadow-sm" data-aos="fade-up">
            @if($setting->campaign_banner_expired_title)
                <p class="text-4xl mb-3">🎉</p>
                <h2 class="font-black text-xl sm:text-2xl mb-2 text-slate-900 dark:text-navy-100">{{ $setting->campaign_banner_expired_title }}</h2>
            @endif
            @if($setting->campaign_banner_expired_text)
                <p class="text-gray-500 dark:text-navy-300 mb-6 max-w-xl mx-auto text-sm sm:text-base">{{ $setting->campaign_banner_expired_text }}</p>
            @endif
            @if($setting->campaign_banner_button_text)
                <a href="{{ $campaignButtonUrl }}" class="inline-block grad-bg text-white px-8 py-4 rounded-2xl font-black shadow-xl hover:scale-105 transition-all duration-300">
                    {{ $setting->campaign_banner_button_text }}
                </a>
            @endif
        </div>
    </template>
</div>
@endif

<section class="bg-white dark:bg-navy-900 py-20 relative z-0">
    <div class="max-w-7xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-12 px-8">
        @php
            // أرقام حقيقية 100% محسوبة من قاعدة البيانات (وليست وهمية)، تُحدَّث تلقائياً
            $statCards = [
                ['value' => $stats['students'], 'label' => __('طالب مسجل'), 'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-2.13a4 4 0 10-4-4 4 4 0 004 4zm6 0a4 4 0 10-4-4'],
                ['value' => $stats['scholarships'], 'label' => __('منحة متاحة'), 'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m-4 6h16v8a2 2 0 01-2 2H6a2 2 0 01-2-2v-8z'],
                ['value' => $stats['successStories'], 'label' => __('قصة نجاح'), 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.539-1.118l1.519-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
                ['value' => $stats['countries'], 'label' => __('دولة حول العالم'), 'icon' => 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ];

            $formatStat = function ($n) {
                if ($n >= 1000) {
                    return '+' . rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'k';
                }
                return $n > 0 ? '+' . $n : $n;
            };
        @endphp
        @foreach($statCards as $index => $stat)
        <div data-aos="fade-up" data-aos-delay="{{ $index * 100 }}" class="text-center group cursor-default">
            <div class="text-gold-600 bg-gold-100 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-6 group-hover:bg-gold-600 group-hover:text-white transition-all duration-500 transform group-hover:rotate-12 shadow-sm">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $stat['icon'] }}"></path>
                </svg>
            </div>
            <h2 class="text-4xl font-black text-slate-900 dark:text-navy-100 mb-2">{{ $formatStat($stat['value']) }}</h2>
            <p class="text-gray-400 dark:text-navy-300 font-medium">{{ $stat['label'] }}</p>
        </div>
        @endforeach
    </div>
</section>

<section class="py-24 px-8 bg-slate-50 dark:bg-navy-900 text-center relative overflow-hidden">
    <div class="relative z-10 mb-20">
        <h2 data-aos="fade-up" class="text-4xl font-black text-slate-900 dark:text-navy-100 mb-4">{{ __('كيف يعمل؟') }}</h2>
        <div data-aos="fade-up" data-aos-delay="200" class="w-24 h-1.5 bg-gold-600 mx-auto rounded-full mb-6"></div>
        <p data-aos="fade-up" data-aos-delay="300" class="text-gray-500 dark:text-navy-300 text-lg max-w-xl mx-auto">{{ __('ثلاث خطوات بسيطة تبعدك عن تحقيق حلمك الدراسي.') }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-10 max-w-6xl mx-auto">
        @foreach([
            ['1', __('ابحث عن المنحة المثالية'), __('استخدم محرك البحث المتقدم المفلتر حسب تخصصك ودولتك.')],
            ['2', __('قدم طلبك بسهولة'), __('مساعدنا الذكي يوجهك خطوة بخطوة لصياغة خطاب النوايا.')],
            ['3', __('تتبع تقدمك'), __('لوحة تحكم خاصة بك لمتابعة حالة القبول في الوقت الفعلي.')]
        ] as $index => $step)
        <div data-aos="fade-up" data-aos-delay="{{ $index * 200 }}"
             class="bg-white dark:bg-navy-800 p-12 rounded-[2.5rem] shadow-sm border border-slate-100 dark:border-navy-700 hover:shadow-2xl transition-all duration-500 hover:-translate-y-4 group">
            <div class="w-20 h-20 bg-slate-50 dark:bg-navy-900 text-gold-600 rounded-[1.5rem] flex items-center justify-center mx-auto mb-8 text-3xl font-black group-hover:bg-gold-600 group-hover:text-white transition-all duration-500 shadow-inner">
                {{ $step[0] }}
            </div>
            <h3 class="font-black text-xl mb-4 text-slate-800 dark:text-navy-100">{{ $step[1] }}</h3>
            <p class="text-gray-400 dark:text-navy-300 leading-relaxed text-sm">{{ $step[2] }}</p>
        </div>
        @endforeach
    </div>
</section>

<section id="team" class="py-24 px-8 bg-white dark:bg-navy-900 scroll-mt-20">
    <div class="text-center mb-16">
        <h2 data-aos="fade-up" class="text-4xl font-black text-slate-900 dark:text-navy-100 mb-4">{{ __('فريقنا') }}</h2>
        <div data-aos="fade-up" data-aos-delay="200" class="w-24 h-1.5 bg-gold-600 mx-auto rounded-full mb-6"></div>
        <p data-aos="fade-up" data-aos-delay="300" class="text-gray-500 dark:text-navy-300 text-lg max-w-xl mx-auto">{{ __('الأشخاص وراء منصة Orbit') }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 max-w-6xl mx-auto">
        @php
            $roleLabels = [
                'super_admin' => __('مؤسس ومدير تنفيذي'),
                'scholarship_admin' => __('خبير منح دراسية'),
                'support_admin' => __('مدير دعم فني'),
            ];
            $roleColors = [
                'super_admin' => 'from-gold-600 to-gold-400',
                'scholarship_admin' => 'from-emerald-500 to-green-500',
                'support_admin' => 'from-orange-500 to-amber-500',
            ];
            $roleBios = [
                'super_admin' => __('يقود المنصة نحو تمكين آلاف الطلاب من تحقيق أحلامهم الدراسية حول العالم.'),
                'scholarship_admin' => __('خبير في مجال المنح الدولية وشراكات الجامعات العالمية ودعم الطلاب.'),
                'support_admin' => __('مختص في تطوير حلول الدعم الفني وتحسين تجربة المستخدم على المنصة.'),
            ];
        @endphp

        @foreach($teamMembers as $member)
        <div data-aos="fade-up" class="bg-slate-50 dark:bg-navy-900 p-8 rounded-[2rem] hover:bg-white dark:hover:bg-navy-800 hover:shadow-xl transition-all duration-500 text-center">
            @if($member->avatar)
                <img src="{{ $member->avatar }}" alt="{{ $member->name }}" class="w-20 h-20 rounded-full object-cover shadow-lg mx-auto mb-5">
            @else
                <div class="w-20 h-20 bg-gradient-to-br {{ $roleColors[$member->role] ?? 'from-gold-600 to-gold-400' }} rounded-full flex items-center justify-center text-white font-black text-2xl shadow-lg mx-auto mb-5">
                    {{ mb_substr($member->name, 0, 1) }}
                </div>
            @endif
            <h4 class="font-black text-xl text-slate-800 dark:text-navy-100">{{ $member->name }}</h4>
            <p class="text-gold-600 font-bold mb-2">{{ $member->job_title ?: ($roleLabels[$member->role] ?? __('عضو فريق')) }}</p>
            <p class="text-slate-500 dark:text-navy-300 text-sm leading-relaxed">{{ $member->team_bio ?: ($roleBios[$member->role] ?? __('خبير في إدارة المنح الدراسية ودعم الطلاب لتحقيق طموحاتهم الأكاديمية.')) }}</p>

            @php
                $memberSocials = [
                    'instagram_url' => ['label' => __('انستقرام'), 'path' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.332.014 7.052.072 2.695.272.273 2.69.073 7.052.014 8.332 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.332 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.668-.072-4.948-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z'],
                    'facebook_url' => ['label' => __('فيسبوك'), 'path' => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 011.141.195v3.325a8.623 8.623 0 00-.653-.036 26.805 26.805 0 00-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 00-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.628-5.373-12-12-12s-12 5.372-12 12c0 5.628 3.874 10.35 9.101 11.647z'],
                    'telegram_url' => ['label' => __('تيليجرام'), 'path' => 'M23.91 3.79L20.3 20.84c-.25 1.21-.98 1.5-1.99.94l-5.5-4.07-2.66 2.57c-.3.3-.55.55-1.1.55l.4-5.56 10.1-9.15c.44-.39-.1-.6-.68-.22L7.72 13.62l-5.44-1.7c-1.18-.37-1.2-1.18.26-1.75L22.46 2.1c.99-.36 1.85.24 1.45 1.7z'],
                    'twitter_url' => ['label' => __('إكس'), 'path' => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z'],
                    'linkedin_url' => ['label' => __('لينكدإن'), 'path' => 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z'],
                    'whatsapp_url' => ['label' => __('واتساب'), 'path' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347zM12.05 0h-.104C5.454 0 .151 5.304.15 11.813c0 2.086.545 4.122 1.578 5.913L.057 24l6.425-1.687a11.86 11.86 0 005.462 1.393h.005c6.494 0 11.797-5.304 11.8-11.814 0-3.156-1.229-6.122-3.462-8.354A11.729 11.729 0 0012.05 0z'],
                ];
                $hasAnySocial = collect($memberSocials)->keys()->contains(fn ($key) => !empty($member->$key));
            @endphp
            @if($hasAnySocial)
                <div class="flex items-center justify-center gap-3 mt-4">
                    @foreach($memberSocials as $key => $social)
                        @if($member->$key)
                            <a href="{{ $member->$key }}" target="_blank" rel="noopener" title="{{ $social['label'] }}"
                               class="w-8 h-8 bg-white dark:bg-navy-800 hover:bg-gold-600 text-slate-400 dark:text-navy-300 hover:text-white rounded-full flex items-center justify-center transition-all shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $social['path'] }}"/></svg>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
        @endforeach
    </div>
</section>

<section class="py-24 px-8 bg-white dark:bg-navy-900">
    <div class="text-center mb-16">
        <h2 data-aos="zoom-in" class="text-4xl font-black text-slate-900 dark:text-navy-100 mb-4 text-navy-900">{{ __('قصص النجاح') }}</h2>
        <p class="text-gray-400 dark:text-navy-300 font-medium">{{ __('طلاب حققوا أحلامهم وانطلقوا نحو العالمية') }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-7xl mx-auto">
        @forelse($testimonials as $index => $testimonial)
        <div data-aos="fade-right" data-aos-delay="{{ $index * 150 }}"
             class="border border-slate-100 dark:border-navy-700 rounded-[2.5rem] p-8 hover:shadow-2xl transition-all duration-500 group bg-slate-50/50 dark:bg-navy-900/50 hover:bg-white dark:hover:bg-navy-800">
            <div class="overflow-hidden rounded-2xl mb-8 shadow-md">
                <img src="{{ $testimonial->avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($testimonial->name) . '&background=6366f1&color=fff&size=400' }}" class="w-full h-52 object-cover transition-transform duration-700 group-hover:scale-110" alt="{{ $testimonial->name }}">
            </div>
            <div class="flex text-yellow-400 mb-4 text-sm tracking-widest group-hover:scale-110 transition-transform">
                @for($i = 0; $i < $testimonial->rating; $i++)★@endfor
            </div>
            <p class="text-slate-600 dark:text-navy-300 italic mb-8 leading-relaxed">"{{ $testimonial->content }}"</p>
            <div class="flex items-center gap-4 border-t border-slate-100 dark:border-navy-700 pt-6">
                <div class="w-14 h-14 bg-gold-600 rounded-2xl flex items-center justify-center font-black text-white shadow-lg shadow-gold-100 group-hover:rotate-12 transition-transform">
                    {{ mb_substr($testimonial->name, 0, 1) }}
                </div>
                <div>
                    <h4 class="font-black text-slate-800 dark:text-navy-100 text-lg">{{ $testimonial->name }}</h4>
                    <a href="{{ route('guest.scholarships', ['q' => $testimonial->university]) }}" class="text-xs text-gold-500 font-bold uppercase tracking-tighter hover:text-gold-700 hover:underline transition inline-block">{{ $testimonial->university }}</a>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full text-center py-16">
            <span class="text-6xl block mb-6 opacity-30">💬</span>
            <h3 class="text-xl font-black text-slate-500 dark:text-navy-300">{{ __('لا توجد تجارب مشاركة حالياً') }}</h3>
        </div>
        @endforelse
    </div>
</section>

<section class="px-8 pb-24">
    <div data-aos="zoom-in-up" class="max-w-6xl mx-auto bg-gradient-to-br from-navy-900 to-navy-800 rounded-[2.5rem] p-16 text-center text-white relative overflow-hidden shadow-[0_20px_50px_rgba(15,27,61,0.3)]">
        <div class="relative z-10">
            <h2 class="text-5xl font-black mb-6">{{ __('جاهز لبدء رحلتك؟') }}</h2>
            <p class="opacity-80 mb-12 text-xl max-w-lg mx-auto">{{ __('انضم إلى آلاف الطلاب الذين حققوا أحلامهم معنا اليوم مجاناً') }}</p>
            <div class="flex justify-center">
                <a href="{{ route('register') }}" class="bg-white text-gold-600 font-black px-16 py-5 rounded-[2rem] hover:bg-slate-100 transition-all duration-300 transform hover:scale-105 active:scale-95 shadow-xl text-lg">
                    {{ __('ابدأ الآن مجاناً') }}
                </a>
            </div>
        </div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-white opacity-10 rounded-full -mr-48 -mt-48 blur-3xl"></div>
        <div class="absolute bottom-0 left-0 w-72 h-72 bg-gold-400 opacity-20 rounded-full -ml-36 -mb-36 blur-2xl"></div>
    </div>
</section>

<script>
    // فيديو الروبوت المتحرك بالهيرو: التكرار مفروض بالجافاسكربت بالإضافة لخاصية loop
    // العادية، حتى لو المستخدم عطّل التكرار يدوياً من قائمة الفأرة اليمنى بالمتصفح.
    (function () {
        const video = document.getElementById('orbitMascotVideo');
        if (!video) return;
        video.addEventListener('ended', function () {
            video.currentTime = 0;
            video.play().catch(() => {});
        });
    })();
</script>
@endsection
