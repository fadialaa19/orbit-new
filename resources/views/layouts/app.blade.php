<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-H7HBHJX5PF"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());

      gtag('config', 'G-H7HBHJX5PF');
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" type="image/png">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', app()->getLocale() === 'en' ? 'Orbit - Your scholarship platform' : 'Orbit - منصتك للحصول على منح دراسية حول العالم')</title>

    <meta name="description" content="@yield('meta_description', app()->getLocale() === 'en' ? 'Orbit helps students discover scholarships worldwide and apply with AI-powered support.' : 'Orbit منصة عربية تساعد الطلاب على اكتشاف المنح الدراسية حول العالم والتقديم عليها بسهولة، بدعم من الذكاء الاصطناعي.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Orbit">
    <meta property="og:title" content="@yield('title', app()->getLocale() === 'en' ? 'Orbit - Your scholarship platform' : 'Orbit - منصتك للحصول على منح دراسية حول العالم')">
    <meta property="og:description" content="@yield('meta_description', app()->getLocale() === 'en' ? 'Orbit helps students discover scholarships worldwide and apply with AI-powered support.' : 'Orbit منصة عربية تساعد الطلاب على اكتشاف المنح الدراسية حول العالم والتقديم عليها بسهولة، بدعم من الذكاء الاصطناعي.')">
    <meta property="og:image" content="{{ asset('assets/images/logo.png') . '?v=3' }}">
    <meta property="og:url" content="{{ url()->current() }}">

    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2130498782125345" crossorigin="anonymous"></script>

    <script type="text/javascript"> var infolinks_pid = 3446696; var infolinks_wsid = 0; </script>
    <script type="text/javascript" src="//resources.infolinks.com/js/infolinks_main.js"></script>

    <script defer crossorigin="anonymous" src="https://unpkg.com/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <script>
        /* Applied before first paint so there's no flash of the wrong theme. */
        @if(\App\Models\Setting::get('dark_mode_enabled', true))
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        @else
        /* المدير عطّل الوضع الليلي - نمسح أي أثر محفوظ محلياً من قبل التعطيل
           حتى ما يضل الموقع عالق بالوضع الليلي عند من فعّله قبل كده. */
        localStorage.removeItem('theme');
        document.documentElement.classList.remove('dark');
        @endif
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css" />

    @include('layouts.partials._brand-styles')
    <style>
        html, body { font-family: 'Cairo', sans-serif; overflow-x: hidden; max-width: 100%; }
        .bg-main { background: #DB8A47; }
        [x-cloak] { display: none !important; }

        /* Orbit Premium Navbar - بطبقة @layer components حتى تقدر يوتيليتيز
           Tailwind (متل lg:hidden) تكسبها بشكل صحيح؛ من غيرها الكلاسات
           المخصصة هون (غير مطبقة بطبقة) بتربح دايماً على أي utility متل
           lg:hidden مهما كان ترتيبها، وهاد كان سبب ظهور زر الهامبرغر
           وقائمة سطح المكتب سوا بنفس الوقت على شاشات اللابتوب. */
        @layer components {
        .orbit-nav-link{position:relative;display:inline-flex;align-items:center;gap:.35rem;padding:.65rem .85rem;border-radius:.8rem;color:#475569;font-size:.88rem;font-weight:700;transition:color .2s ease,background-color .2s ease}
        .dark .orbit-nav-link{color:#cbd5e1}
        .orbit-nav-link:hover{color:#ea580c;background:rgba(249,115,22,.06)}
        .orbit-nav-active{color:#ea580c!important;background:rgba(249,115,22,.08)}
        .orbit-nav-active::after{content:"";position:absolute;bottom:.2rem;left:50%;width:18px;height:3px;border-radius:999px;background:#f97316;transform:translateX(-50%)}
        .orbit-nav-icon{width:38px;height:38px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;color:#64748b;background:#f8fafc;border:1px solid #e2e8f0;transition:all .2s ease}
        .dark .orbit-nav-icon{color:#cbd5e1;background:#172033;border-color:#27344d}
        .orbit-nav-icon:hover{color:#ea580c;border-color:rgba(249,115,22,.35);transform:translateY(-1px)}
        .orbit-lang-btn{min-width:38px;height:38px;padding:0 .55rem;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;color:#475569;background:#f8fafc;border:1px solid #e2e8f0;font-size:.7rem;font-weight:900;transition:all .2s ease}
        .dark .orbit-lang-btn{color:#e2e8f0;background:#172033;border-color:#27344d}
        .orbit-lang-btn:hover{color:#ea580c;border-color:rgba(249,115,22,.35)}
        .orbit-login-btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:40px;padding:0 .95rem;border-radius:12px;color:#334155;background:#fff;border:1px solid #e2e8f0;font-size:.82rem;font-weight:800;transition:all .2s ease}
        .dark .orbit-login-btn{color:#e2e8f0;background:#172033;border-color:#27344d}
        .orbit-login-btn:hover{color:#ea580c;border-color:rgba(249,115,22,.35);transform:translateY(-1px)}
        .orbit-logout-btn{padding:.55rem .5rem;color:#64748b;font-size:.78rem;font-weight:800;transition:color .2s ease}
        .orbit-logout-btn:hover{color:#dc2626}
        .orbit-cta-btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;min-height:42px;padding:0 1.05rem;border-radius:13px;color:#fff;background:linear-gradient(135deg,#ff7a18 0%,#f97316 55%,#ea580c 100%);box-shadow:0 10px 24px -12px rgba(234,88,12,.75);font-size:.82rem;font-weight:900;transition:all .2s ease}
        .orbit-cta-btn:hover{transform:translateY(-2px);box-shadow:0 14px 28px -12px rgba(234,88,12,.85)}
        .orbit-mobile-btn{width:44px;height:44px;border-radius:13px;display:inline-flex;align-items:center;justify-content:center;color:#334155;background:#f8fafc;border:1px solid #e2e8f0}
        .dark .orbit-mobile-btn{color:#e2e8f0;background:#172033;border-color:#27344d}
        .orbit-mobile-link{display:flex;align-items:center;min-height:46px;padding:0 .9rem;border-radius:12px;color:#475569;font-size:.9rem;font-weight:800;transition:all .2s ease}
        .dark .orbit-mobile-link{color:#cbd5e1}
        .orbit-mobile-link:hover{color:#ea580c;background:rgba(249,115,22,.07)}
        .orbit-mobile-active{color:#ea580c!important;background:rgba(249,115,22,.09)}
        .orbit-mobile-action{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 .9rem;border-radius:11px;color:#475569;background:#f8fafc;border:1px solid #e2e8f0;font-size:.8rem;font-weight:800}
        .dark .orbit-mobile-action{color:#e2e8f0;background:#172033;border-color:#27344d}
        .orbit-mobile-danger:hover{color:#dc2626}
        .orbit-mobile-cta{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:40px;padding:0 1rem;border-radius:11px;color:#fff;background:linear-gradient(135deg,#ff7a18,#ea580c);font-size:.8rem;font-weight:900;box-shadow:0 8px 20px -12px rgba(234,88,12,.8)}
        @media (max-width:1023px){.orbit-mobile-action,.orbit-mobile-cta{flex:1 1 auto}}
        }

        /* أنيميشن AOS كان بيعلق أحياناً بحالته الأولية (شفاف ومزاح عن مكانه) بسبب
           تعارض CSS layers بين Tailwind v4 وستايل AOS غير المُطبَّق بطبقة -
           هاد التوكيد الصريح بيضمن رجوع العنصر لحالته الطبيعية دايماً بعد التفعيل. */
        [data-aos].aos-animate {
            opacity: 1 !important;
            transform: none !important;
        }
    </style>
    @include('layouts.partials._localization')
</head>
<body class="bg-gray-50 dark:bg-navy-950 text-right transition-colors">

    {{-- Orbit Premium Navbar - عائم فوق طبقة الهيرو، دايماً بخلفية زجاجية
         (معتّمة + ضبابية)، بيختفي لتحت عند النزول بالسكرول وبيرجع يظهر عند
         الطلوع لفوق. --}}
    <nav x-data="{
            mobileNavOpen: false,
            servicesOpen: false,
            theme: localStorage.getItem('theme') === 'dark',
            navVisible: true,
            lastScrollY: 0,
         }"
         x-init="
            lastScrollY = window.scrollY;
            window.addEventListener('scroll', () => {
                const y = window.scrollY;
                navVisible = y < 80 || y < lastScrollY;
                lastScrollY = y;
            });
         "
         @keydown.escape.window="mobileNavOpen = false; servicesOpen = false"
         :class="navVisible ? 'translate-y-0' : '-translate-y-full'"
         class="fixed top-0 inset-x-0 z-50 border-b border-white/40 dark:border-navy-800/60 bg-white/70 dark:bg-navy-900/70 backdrop-blur-xl shadow-[0_10px_40px_-18px_rgba(15,23,42,.25)] transition-transform duration-300">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10">
            <div class="h-[76px] flex items-center justify-between gap-6">

                <a href="/" class="group flex items-center gap-3 shrink-0" aria-label="Orbit - {{ __('الرئيسية') }}">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl bg-orange-500/20 blur-lg opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" alt="Orbit Logo"
                             class="relative h-11 w-11 rounded-2xl object-cover shadow-sm transition-transform duration-300 group-hover:scale-105">
                    </div>
                    <div class="hidden sm:block leading-none">
                        <span class="block text-xl font-black tracking-tight text-slate-900 dark:text-white">Orbit</span>
                        <span class="block mt-1 text-[9px] font-bold text-orange-500">{{ __('منصتك للمنح الدراسية') }}</span>
                    </div>
                </a>

                <div class="hidden lg:flex items-center gap-1.5">
                    <a href="/" class="orbit-nav-link {{ request()->is('/') ? 'orbit-nav-active' : '' }}">{{ __('الرئيسية') }}</a>
                    <a href="{{ route('guest.scholarships') }}" class="orbit-nav-link {{ request()->routeIs('guest.scholarships*') ? 'orbit-nav-active' : '' }}">{{ __('المنح الدراسية') }}</a>

                    <div class="relative" @click.outside="servicesOpen = false">
                        <button type="button" @click="servicesOpen = !servicesOpen"
                                class="orbit-nav-link inline-flex items-center gap-1.5 {{ request()->routeIs('guest.services*') ? 'orbit-nav-active' : '' }}"
                                :aria-expanded="servicesOpen">
                            {{ __('الخدمات') }}
                            <svg class="w-4 h-4 transition-transform duration-200" :class="servicesOpen ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="servicesOpen" x-cloak
                             class="absolute right-0 top-full mt-3 w-64 rounded-2xl border border-slate-200/80 dark:border-navy-700 bg-white/95 dark:bg-navy-900/95 p-2 shadow-2xl backdrop-blur-xl">
                            @if(\App\Models\SupportModuleSetting::options('projects')['enabled'])<a href="{{ route('support.projects.index') }}" class="block rounded-xl px-3 py-3 font-bold hover:bg-orange-50">{{ __('دعم المشاريع') }}</a>@endif
                            @if(\App\Models\SupportModuleSetting::options('finance')['enabled'] ?? false)<a href="{{ route('support.funds.index') }}" class="block rounded-xl px-3 py-3 font-bold hover:bg-orange-50">{{ __('الدعم المالي') }}</a>@endif
                            <a href="{{ route('guest.services') }}"
                               class="group flex items-center gap-3 rounded-xl px-3 py-3 hover:bg-orange-50 dark:hover:bg-navy-800 transition">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">✦</span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-800 dark:text-white">{{ __('خدمات Orbit') }}</span>
                                    <span class="block mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('اكتشف جميع خدماتنا') }}</span>
                                </span>
                            </a>
                            <a href="{{ route('guest.services.documents') }}"
                               class="group flex items-center gap-3 rounded-xl px-3 py-3 hover:bg-orange-50 dark:hover:bg-navy-800 transition">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-navy-800 dark:text-slate-300">▤</span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-800 dark:text-white">{{ __('الأوراق الرسمية') }}</span>
                                    <span class="block mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ __('معلومات ووثائق مهمة') }}</span>
                                </span>
                            </a>
                        </div>
                    </div>

                    <a href="{{ route('guest.about') }}" class="orbit-nav-link {{ request()->routeIs('guest.about') ? 'orbit-nav-active' : '' }}">{{ __('عن المنصة') }}</a>
                    @if(\App\Models\Setting::get('meets_enabled', true))
                        <a href="{{ route('guest.meets.index') }}" class="orbit-nav-link {{ request()->routeIs('guest.meets.*') ? 'orbit-nav-active' : '' }}">{{ __('اللقاءات') }}</a>
                    @endif
                    @if(\App\Models\Setting::get('announcements_enabled', true))
                        <a href="{{ route('guest.announcements.index') }}" class="orbit-nav-link {{ request()->routeIs('guest.announcements.*') ? 'orbit-nav-active' : '' }}">{{ __('الإعلانات') }}</a>
                    @endif
                    <a href="{{ route('guest.contact') }}" class="orbit-nav-link {{ request()->routeIs('guest.contact') ? 'orbit-nav-active' : '' }}">{{ __('تواصل معنا') }}</a>
                </div>

                <div class="hidden lg:flex items-center gap-3">
                    @if(\App\Models\Setting::get('dark_mode_enabled', true))
                        <button type="button"
                                @click="theme = !theme; document.documentElement.classList.toggle('dark', theme); localStorage.setItem('theme', theme ? 'dark' : 'light')"
                                class="orbit-nav-icon" aria-label="{{ __('تبديل الوضع الليلي') }}">
                            <svg x-show="!theme" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.354 15.354A9 9 0 0 1 8.646 3.646 9.003 9.003 0 0 0 12 21a9 9 0 0 0 8.354-5.646Z"/>
                            </svg>
                            <svg x-show="theme" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364-.707-.707M6.343 6.343l-.707-.707m12.728 0-.707.707M6.343 17.657l-.707.707M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z"/>
                            </svg>
                        </button>
                    @endif

                    @if(\App\Models\Setting::get('language_switch_enabled', true))
                        <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}">
                            @csrf
                            <button type="submit" class="orbit-lang-btn">{{ app()->getLocale() === 'en' ? 'AR' : 'EN' }}</button>
                        </form>
                    @endif

                    @auth
                        <a href="{{ auth()->user()->role === 'student' ? route('dashboard.student') : url('/admin/dashboard') }}" class="orbit-login-btn">
                            {{ __('لوحة التحكم') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="orbit-logout-btn">{{ __('تسجيل الخروج') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="orbit-login-btn">{{ __('تسجيل الدخول') }}</a>
                        <a href="{{ route('register') }}" class="orbit-cta-btn">
                            {{ __('ابدأ الآن') }}
                            <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>
                        </a>
                    @endauth
                </div>

                <button @click="mobileNavOpen = !mobileNavOpen" class="lg:hidden orbit-mobile-btn"
                        aria-label="{{ __('فتح القائمة') }}" :aria-expanded="mobileNavOpen">
                    <svg x-show="!mobileNavOpen" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileNavOpen" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 6l12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>

            <div x-show="mobileNavOpen" x-cloak class="lg:hidden pb-5">
                <div class="rounded-2xl border border-slate-200/80 dark:border-navy-700 bg-white/95 dark:bg-navy-900/95 p-2 shadow-xl backdrop-blur-xl">
                    <a href="/" @click="mobileNavOpen = false" class="orbit-mobile-link {{ request()->is('/') ? 'orbit-mobile-active' : '' }}">{{ __('الرئيسية') }}</a>
                    <a href="{{ route('guest.scholarships') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('المنح الدراسية') }}</a>
                    <a href="{{ route('guest.services') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('الخدمات') }}</a>
                    <a href="{{ route('guest.services.documents') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('الأوراق الرسمية') }}</a>
                    @if(\App\Models\SupportModuleSetting::options('projects')['enabled'])<a href="{{ route('support.projects.index') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('دعم المشاريع') }}</a>@endif
                    @if(\App\Models\SupportModuleSetting::options('finance')['enabled'] ?? false)<a href="{{ route('support.funds.index') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('الدعم المالي') }}</a>@endif
                    <a href="{{ route('guest.about') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('عن المنصة') }}</a>
                    @if(\App\Models\Setting::get('meets_enabled', true))
                        <a href="{{ route('guest.meets.index') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('اللقاءات') }}</a>
                    @endif
                    @if(\App\Models\Setting::get('announcements_enabled', true))
                        <a href="{{ route('guest.announcements.index') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('الإعلانات') }}</a>
                    @endif
                    <a href="{{ route('guest.contact') }}" @click="mobileNavOpen = false" class="orbit-mobile-link">{{ __('تواصل معنا') }}</a>

                    <div class="my-2 border-t border-slate-100 dark:border-navy-700"></div>

                    <div class="flex flex-wrap items-center gap-2 px-2 py-2">
                        @if(\App\Models\Setting::get('dark_mode_enabled', true))
                            <button type="button"
                                    @click="theme = !theme; document.documentElement.classList.toggle('dark', theme); localStorage.setItem('theme', theme ? 'dark' : 'light')"
                                    class="orbit-nav-icon" aria-label="{{ __('تبديل الوضع الليلي') }}">
                                <svg x-show="!theme" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.354 15.354A9 9 0 0 1 8.646 3.646 9.003 9.003 0 0 0 12 21a9 9 0 0 0 8.354-5.646Z"/>
                                </svg>
                                <svg x-show="theme" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364-.707-.707M6.343 6.343l-.707-.707m12.728 0-.707.707M6.343 17.657l-.707.707M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z"/>
                                </svg>
                            </button>
                        @endif
                        @if(\App\Models\Setting::get('language_switch_enabled', true))
                            <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}">
                                @csrf
                                <button type="submit" class="orbit-lang-btn">{{ app()->getLocale() === 'en' ? 'AR' : 'EN' }}</button>
                            </form>
                        @endif
                        @auth
                            <a href="{{ auth()->user()->role === 'student' ? route('dashboard.student') : url('/admin/dashboard') }}" class="orbit-mobile-action">{{ __('لوحة التحكم') }}</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="orbit-mobile-action orbit-mobile-danger">{{ __('تسجيل الخروج') }}</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="orbit-mobile-action">{{ __('تسجيل الدخول') }}</a>
                            <a href="{{ route('register') }}" class="orbit-mobile-cta">
                                {{ __('ابدأ الآن') }}
                                <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                </svg>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </nav>

    {{-- الناف بار صار fixed وطلع برا التدفق الطبيعي، فلازم تعويض ارتفاعه هون
         حتى ما يغطي أول محتوى بكل صفحات الزوار - ماعدا الصفحة الرئيسية يلي
         بتلغي هاد الـ padding عمداً عشان صورة الهيرو تبلش من فوق تماماً تحت
         الناف بار الشفاف. --}}
    <main class="@yield('main-class', 'pt-[76px]')">
        @yield('content')
    </main>

    <footer dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative overflow-hidden bg-slate-950 text-white mt-20">
    <div class="absolute -top-32 -left-32 w-80 h-80 rounded-full bg-orange-500/10 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 rounded-full bg-orange-400/10 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-7xl mx-auto px-6 lg:px-8 pt-16 pb-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr] gap-10 lg:gap-14">

            <div>
                <a href="/" class="inline-flex items-center gap-3 mb-6 group">
                    <span class="w-12 h-12 rounded-2xl bg-white/10 border border-white/10 flex items-center justify-center group-hover:bg-orange-500/20 transition">
                        <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" alt="Orbit" class="h-9 w-9 rounded-xl object-cover">
                    </span>
                    <span class="text-right">
                        <span class="block font-black text-xl leading-none">Orbit</span>
                        <span class="block mt-1 text-[10px] text-orange-400 font-bold">{{ __('منصتك للمنح الدراسية') }}</span>
                    </span>
                </a>
                <p class="text-slate-400 leading-8 text-sm max-w-sm">
                    {{ __('منصة عربية ذكية تساعد الطلاب على اكتشاف المنح الدراسية حول العالم، مقارنة الفرص، وبدء رحلتهم الأكاديمية بثقة.') }}
                </p>

                <div class="flex items-center gap-2 mt-6">
                    @php
                        $footerSocialLinks = [
                            'whatsapp_url' => ['label' => 'واتساب', 'path' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z M12 2C6.477 2 2 6.477 2 12c0 1.821.487 3.53 1.338 5L2 22l5.2-1.304A9.955 9.955 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2z'],
                            'facebook_url' => ['label' => 'فيسبوك', 'path' => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 011.141.195v3.325a8.623 8.623 0 00-.653-.036 26.805 26.805 0 00-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 00-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.628-5.373-12-12-12s-12 5.372-12 12c0 5.628 3.874 10.35 9.101 11.647z'],
                            'instagram_url' => ['label' => 'انستقرام', 'path' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.332.014 7.052.072 2.695.272.273 2.69.073 7.052.014 8.332 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.332 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.668-.072-4.948-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z'],
                            'telegram_url' => ['label' => 'تيليجرام', 'path' => 'M23.91 3.79L20.3 20.84c-.25 1.21-.98 1.5-1.99.94l-5.5-4.07-2.66 2.57c-.3.3-.55.55-1.1.55l.4-5.56 10.1-9.15c.44-.39-.1-.6-.68-.22L7.72 13.62l-5.44-1.7c-1.18-.37-1.2-1.18.26-1.75L22.46 2.1c.99-.36 1.85.24 1.45 1.7z'],
                        ];
                    @endphp
                    @foreach($footerSocialLinks as $key => $social)
                        @if(\App\Models\Setting::get($key))
                            <a href="{{ \App\Models\Setting::get($key) }}" target="_blank" rel="noopener noreferrer" title="{{ $social['label'] }}"
                               class="w-10 h-10 rounded-xl bg-white/5 border border-white/10 hover:bg-orange-500 hover:border-orange-500 flex items-center justify-center transition-all duration-200">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $social['path'] }}"/></svg>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div>
                <h4 class="font-black text-white mb-5">{{ __('استكشف Orbit') }}</h4>
                <ul class="space-y-3 text-sm text-slate-400">
                    <li><a href="/" class="hover:text-orange-400 transition">{{ __('الرئيسية') }}</a></li>
                    <li><a href="{{ route('guest.scholarships') }}" class="hover:text-orange-400 transition">{{ __('المنح الدراسية') }}</a></li>
                    <li><a href="{{ route('guest.services') }}" class="hover:text-orange-400 transition">{{ __('الخدمات') }}</a></li>
                    <li><a href="{{ route('guest.services.documents') }}" class="hover:text-orange-400 transition">{{ __('الأوراق الرسمية') }}</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-black text-white mb-5">{{ __('عن Orbit') }}</h4>
                <ul class="space-y-3 text-sm text-slate-400">
                    <li><a href="{{ route('guest.about') }}" class="hover:text-orange-400 transition">{{ __('عن المنصة') }}</a></li>
                    @if(\App\Models\Setting::get('meets_enabled', true))
                        <li><a href="{{ route('guest.meets.index') }}" class="hover:text-orange-400 transition">{{ __('اللقاءات') }}</a></li>
                    @endif
                    @if(\App\Models\Setting::get('announcements_enabled', true))
                        <li><a href="{{ route('guest.announcements.index') }}" class="hover:text-orange-400 transition">{{ __('الإعلانات') }}</a></li>
                    @endif
                    <li><a href="{{ route('guest.contact') }}" class="hover:text-orange-400 transition">{{ __('تواصل معنا') }}</a></li>
                    <li><a href="{{ route('guest.privacy-policy') }}" class="hover:text-orange-400 transition">{{ __('سياسة الخصوصية وشروط الاستخدام') }}</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-orange-400 transition">{{ __('تسجيل الدخول') }}</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-orange-400 transition">{{ __('إنشاء حساب') }}</a></li>
                </ul>
            </div>

            <div>
                @php
                    $contactEmail = \App\Models\Setting::get('contact_email', 'orbit.ships@gmail.com');
                    $contactPhone = \App\Models\Setting::get('contact_phone', '+970 59 270 4945');
                @endphp
                <h4 class="font-black text-white mb-5">{{ __('تواصل معنا') }}</h4>
                <p class="text-slate-400 text-sm leading-7 mb-3">{{ __('نحن هنا لمساعدتك في بدء رحلتك الدراسية.') }}</p>
                <a href="mailto:{{ $contactEmail }}" class="block text-sm text-slate-300 hover:text-orange-400 transition" dir="ltr">{{ $contactEmail }}</a>
                <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}" class="block mt-2 text-sm text-slate-300 hover:text-orange-400 transition" dir="ltr">{{ $contactPhone }}</a>
            </div>
        </div>

        <div class="border-t border-white/10 mt-12 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <p>© {{ date('Y') }} Orbit. {{ __('جميع الحقوق محفوظة لـ') }} <a href="https://github.com/fadialaa19" target="_blank" rel="noopener noreferrer" class="font-black text-orange-300 hover:text-orange-200 transition">فادي العلاء</a></p>
            <p>{{ __('تصميم وتطوير') }} <a href="https://github.com/fadialaa19" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-full border border-orange-400/30 bg-orange-400/10 px-3 py-1 font-black text-orange-300 hover:bg-orange-400/20 transition">✦ Fadi Alaa</a></p>
        </div>
    </div>
</footer>


    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
  AOS.init({
    duration: 1000,
    once: true,
  });
  // خط Cairo والصور بيوصلوا بعد أول init، وهاد بيخلي حسابات AOS لمواقع
  // العناصر تصير قديمة فيبقى العنصر عالق بحالته قبل الأنيميشن (شفاف وبمكانه
  // الأصلي المزاح) - إعادة الحساب بعد اكتمال التحميل بيحل المشكلة نهائياً.
  window.addEventListener('load', () => AOS.refresh());
</script>

@if(\App\Models\Setting::get('ai_chat_enabled', true))
    @include('components.groq-chat')
@endif
@include('layouts.partials._deferred-translations')
@include('layouts.partials._active-usage')
@include('layouts.partials._student-upload-limit')
</body>
</html>
