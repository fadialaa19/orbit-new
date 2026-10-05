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
    <title>{{ __('لوحة التحكم') }} - @yield('title', __('منحي'))</title>
    <script>
        @if(\App\Models\Setting::get('dark_mode_enabled', true))
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        @else
        localStorage.removeItem('theme');
        document.documentElement.classList.remove('dark');
        @endif
    </script>

<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script defer crossorigin="anonymous" src="https://unpkg.com/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Cairo', sans-serif; }
        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #DB8A47; border-radius: 10px; }
    </style>
    @include('layouts.partials._localization')
</head>
<body class="bg-slate-50 dark:bg-navy-950 transition-colors" x-data="studentLayout()">

    {{-- الشريط الجانبي: ثابت وقابل للطي لأيقونات فقط على الشاشات الكبيرة،
         وقائمة منزلقة كاملة على الجوال (نفس نمط لوحة الأدمن). --}}
    <aside class="fixed inset-y-0 start-0 z-50 bg-white dark:bg-navy-900 border-e border-slate-100 dark:border-navy-800 flex flex-col transition-transform duration-300 lg:translate-x-0 shadow-sm w-72"
           :class="[sidebarOpen ? 'translate-x-0' : (isRtl ? 'translate-x-full lg:translate-x-0' : '-translate-x-full lg:translate-x-0'), sidebarCollapsed ? 'lg:w-20' : 'lg:w-72']">

        <div class="p-5 flex items-center gap-3" :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
            <a href="/" class="shrink-0"><img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" class="h-10 w-10 rounded-2xl object-cover"></a>
            <div x-show="!sidebarCollapsed">
                <h2 class="font-black text-lg text-slate-900 dark:text-white leading-tight">Orbit</h2>
                <p class="text-[10px] text-gold-500 font-bold uppercase tracking-wider">{{ __('لوحة الطالب') }}</p>
            </div>
        </div>

        <nav class="flex-1 px-3 py-2 space-y-1.5 overflow-y-auto overflow-x-hidden">
            @php
                $navLinks = [
                    ['route' => 'dashboard.student', 'is' => 'dashboard/student', 'label' => __('لوحة التحكم'), 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                    ['route' => 'dashboard.scholarships', 'is' => 'dashboard/scholarships*', 'label' => __('المنح'), 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.577 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                    ['route' => 'dashboard.favorites', 'is' => 'dashboard/favorites*', 'label' => __('المفضلات'), 'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
                    ['route' => 'dashboard.communications', 'is' => 'dashboard/communications*', 'label' => __('مركز التواصل'), 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                    ['route' => 'dashboard.community', 'is' => 'dashboard/community*', 'label' => __('المجتمع'), 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
                    ['route' => 'guest.meets.index', 'is' => 'meets*', 'label' => __('اللقاءات'), 'icon' => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
                    ['route' => 'dashboard.announcements', 'is' => 'dashboard/announcements*', 'label' => __('الإعلانات'), 'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                    ['route' => 'dashboard.document-requests', 'is' => 'dashboard/document-requests*', 'label' => __('الأوراق الرسمية'), 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['route' => 'dashboard.testimonial', 'is' => 'dashboard/testimonial*', 'label' => __('شارك تجربتك'), 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
                    ['route' => 'dashboard.xp', 'is' => 'dashboard/xp*', 'label' => __('نقاطي'), 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
                ];

                // إخفاء رابط "الأوراق الرسمية" بالكامل من القائمة الجانبية لو الأدمن
                // أوقف خدمة استخراج الأوراق من الإعدادات.
                if (!\App\Models\Setting::get('document_service_enabled', true)) {
                    $navLinks = array_values(array_filter($navLinks, fn ($link) => $link['route'] !== 'dashboard.document-requests'));
                }

                // إخفاء رابط "المجتمع" بالكامل لو الأدمن أوقف خدمة المجتمعات
                if (!\App\Models\Setting::get('communities_enabled', true)) {
                    $navLinks = array_values(array_filter($navLinks, fn ($link) => $link['route'] !== 'dashboard.community'));
                }

                // إخفاء رابط "مركز التواصل" لو الأدمن أوقفه من الإعدادات
                if (!\App\Models\Setting::get('communications_enabled', true)) {
                    $navLinks = array_values(array_filter($navLinks, fn ($link) => $link['route'] !== 'dashboard.communications'));
                }

                // إخفاء رابط "نقاطي" لو الأدمن أوقف نظام XP من الإعدادات
                if (!\App\Models\Setting::get('xp_enabled', true)) {
                    $navLinks = array_values(array_filter($navLinks, fn ($link) => $link['route'] !== 'dashboard.xp'));
                }

                // إخفاء رابط "الإعلانات" لو الأدمن أوقفها من الإعدادات
                if (!\App\Models\Setting::get('announcements_enabled', true)) {
                    $navLinks = array_values(array_filter($navLinks, fn ($link) => $link['route'] !== 'dashboard.announcements'));
                }

                // إخفاء رابط "اللقاءات" لو الأدمن أوقفها من الإعدادات
                if (!\App\Models\Setting::get('meets_enabled', true)) {
                    $navLinks = array_values(array_filter($navLinks, fn ($link) => $link['route'] !== 'guest.meets.index'));
                }
            @endphp

            @foreach($navLinks as $link)
            <div class="relative" x-data="{ hovering: false }" @mouseenter="hovering = true" @mouseleave="hovering = false">
                <a href="{{ route($link['route']) }}"
                   class="flex items-center gap-4 px-4 py-3 rounded-[1.1rem] font-bold text-sm transition-all active:scale-[0.97] {{ request()->is($link['is']) ? 'bg-gold-100 dark:bg-navy-800 text-gold-600' : 'text-slate-600 dark:text-navy-100 hover:bg-gold-50 hover:text-gold-600 dark:hover:bg-navy-800 dark:hover:text-gold-400 active:bg-gold-100 dark:active:bg-navy-700' }}"
                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    <svg class="w-5 h-5 opacity-80 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $link['icon'] }}"/></svg>
                    <span x-show="!sidebarCollapsed">{{ $link['label'] }}</span>
                </a>
                {{-- تلميح يظهر بجانب الأيقونة فقط لما القائمة تكون مطوية على شاشة كبيرة --}}
                <span x-show="sidebarCollapsed && hovering" x-cloak
                      class="hidden lg:block pointer-events-none absolute top-1/2 -translate-y-1/2 end-full me-3 px-3 py-1.5 bg-slate-900 text-white text-[11px] font-bold rounded-lg whitespace-nowrap z-50">
                    {{ $link['label'] }}
                </span>
            </div>
            @endforeach

            @if(\App\Models\Setting::get('qr_login_enabled', true))
            <div class="relative mt-4" x-data="qrScanner()">
                <button @click="open()"
                        class="w-full flex items-center gap-4 px-4 py-3 rounded-[1.1rem] font-bold text-sm text-slate-600 dark:text-navy-100 hover:bg-gold-50 hover:text-gold-600 dark:hover:bg-navy-800 dark:hover:text-gold-400 active:bg-gold-100 dark:active:bg-navy-700 active:scale-[0.97] transition-all"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    <svg class="w-5 h-5 opacity-80 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 12h2M12 8h2v2h-2V8zM4 4h6v6H4V4zm0 10h6v6H4v-6zm10-10h6v6h-6V4z"/></svg>
                    <span x-show="!sidebarCollapsed">{{ __('تسجيل جهاز جديد (QR)') }}</span>
                </button>

                <div x-show="showModal" x-cloak style="display:none" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4" @click.self="close()">
                    <div class="bg-white dark:bg-navy-900 rounded-3xl p-6 max-w-sm w-full text-center">
                        <h3 class="font-black text-lg text-slate-800 dark:text-white mb-1">{{ __('تسجيل جهاز جديد') }}</h3>
                        <p class="text-slate-400 dark:text-navy-100/70 text-sm mb-4" x-text="statusText"></p>
                        <div id="qr-scanner-reader" class="rounded-2xl overflow-hidden"></div>
                        <button type="button" @click="close()" class="mt-4 text-slate-400 dark:text-navy-100/70 hover:text-slate-600 font-bold text-sm">{{ __('إغلاق') }}</button>
                    </div>
                </div>
            </div>
            @endif

            @if(\App\Models\Setting::get('dark_mode_enabled', true))
            <div class="relative mt-4" x-data="{ theme: localStorage.getItem('theme') === 'dark' }">
                <button @click="theme = !theme; document.documentElement.classList.toggle('dark', theme); localStorage.setItem('theme', theme ? 'dark' : 'light')"
                        class="w-full flex items-center gap-4 px-4 py-3 rounded-[1.1rem] font-bold text-sm text-slate-600 dark:text-navy-100 hover:bg-gold-50 hover:text-gold-600 dark:hover:bg-navy-800 dark:hover:text-gold-400 active:bg-gold-100 dark:active:bg-navy-700 active:scale-[0.97] transition-all"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    <svg x-show="!theme" class="w-5 h-5 opacity-80 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                    <svg x-show="theme" x-cloak class="w-5 h-5 opacity-80 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span x-show="!sidebarCollapsed" x-text="theme ? {{ Js::from(__('الوضع الفاتح')) }} : {{ Js::from(__('الوضع الداكن')) }}"></span>
                </button>
            </div>
            @endif

            @if(\App\Models\Setting::get('language_switch_enabled', true))
            <div class="relative mt-1">
                <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-4 px-4 py-3 rounded-[1.1rem] font-bold text-sm text-slate-600 dark:text-navy-100 hover:bg-gold-50 hover:text-gold-600 dark:hover:bg-navy-800 dark:hover:text-gold-400 active:bg-gold-100 dark:active:bg-navy-700 active:scale-[0.97] transition-all"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                        <svg class="w-5 h-5 opacity-80 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" /></svg>
                        <span x-show="!sidebarCollapsed">{{ app()->getLocale() === 'en' ? 'العربية' : 'English' }}</span>
                    </button>
                </form>
            </div>
            @endif

            <form method="POST" action="{{ route('logout') }}" id="logout-form" class="hidden">@csrf</form>
            <div class="relative mt-4" x-data="{ hovering: false }" @mouseenter="hovering = true" @mouseleave="hovering = false">
                <button onclick="document.getElementById('logout-form').submit()"
                        class="w-full flex items-center gap-4 px-4 py-3 rounded-[1.1rem] font-bold text-sm text-rose-500 hover:bg-rose-50 dark:hover:bg-navy-800 active:bg-rose-100 dark:active:bg-navy-700 active:scale-[0.97] transition-all"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span x-show="!sidebarCollapsed">{{ __('تسجيل الخروج') }}</span>
                </button>
                <span x-show="sidebarCollapsed && hovering" x-cloak
                      class="hidden lg:block pointer-events-none absolute top-1/2 -translate-y-1/2 end-full me-3 px-3 py-1.5 bg-slate-900 text-white text-[11px] font-bold rounded-lg whitespace-nowrap z-50">
                    {{ __('تسجيل الخروج') }}
                </span>
            </div>
        </nav>

        {{-- زر طي/فتح القائمة - شاشات كبيرة فقط --}}
        <button @click="toggleCollapse()" class="hidden lg:flex items-center justify-center gap-2 p-4 border-t border-slate-50 text-slate-400 hover:text-gold-600 hover:bg-slate-50 transition-all font-bold text-xs">
            <svg class="w-4 h-4 transition-transform" :class="sidebarCollapsed === isRtl ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
            <span x-show="!sidebarCollapsed">{{ __('طي القائمة') }}</span>
        </button>
    </aside>

    <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 lg:hidden"></div>

    <div class="flex flex-col min-h-screen" :class="sidebarCollapsed ? 'lg:ms-20' : 'lg:ms-72'">
        <header class="bg-white/80 dark:bg-navy-900/80 backdrop-blur-xl border-b border-slate-100 dark:border-navy-800 px-4 md:px-8 py-3 sticky top-0 z-30 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4 flex-1">
                <button @click="sidebarOpen = true" class="lg:hidden text-slate-600 dark:text-navy-100 p-2 hover:bg-slate-50 dark:hover:bg-navy-800 rounded-xl transition shrink-0" aria-label="{{ __('فتح القائمة') }}">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div class="hidden md:block flex-1 max-w-md">
                    @yield('header_search')
                </div>
            </div>

            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard.notifications') }}" class="relative text-slate-400 dark:text-navy-100/70 hover:text-gold-600 transition p-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" stroke-width="2"/></svg>
                    <span class="absolute top-0 right-0 w-2 h-2 bg-red-500 rounded-full border-2 border-white dark:border-navy-900"></span>
                </a>

                <div class="relative" x-data="{ open: false }">
                    <div @click="open = !open" class="flex items-center gap-3 group cursor-pointer">
                        <div class="text-left hidden sm:block">
                            <p class="text-xs font-black text-slate-800 dark:text-white leading-none">{{ Auth::user()->name }}</p>
                            <p class="text-[10px] text-slate-400 dark:text-navy-100/70 font-bold mt-1 text-right italic">{{ __('طالب') }}</p>
                        </div>
                        @if(Auth::user()->avatar)
                            <img src="{{ Auth::user()->avatar }}" alt="{{ Auth::user()->name }}" class="w-10 h-10 rounded-2xl object-cover shadow-lg">
                        @else
                            <div class="w-10 h-10 bg-gradient-to-tr from-gold-600 to-gold-400 rounded-2xl flex items-center justify-center text-white font-black shadow-lg">
                                {{ mb_substr(Auth::user()->name, 0, 1) }}
                            </div>
                        @endif
                    </div>

                    <div x-show="open" @click.away="open = false" x-cloak x-transition
                         class="absolute end-0 mt-3 w-48 bg-white dark:bg-navy-900 rounded-2xl shadow-xl border border-slate-100 dark:border-navy-800 py-2 z-50">
                        <a href="{{ route('dashboard.profile') }}" class="flex items-center justify-end gap-3 px-4 py-2 text-xs font-bold text-slate-600 dark:text-navy-100 hover:bg-slate-50 dark:hover:bg-navy-800 hover:text-gold-600 transition">
                            <span>{{ __('الملف الشخصي') }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-width="2"/></svg>
                        </a>
                        <a href="{{ route('dashboard.settings') }}" class="flex items-center justify-end gap-3 px-4 py-2 text-xs font-bold text-slate-600 dark:text-navy-100 hover:bg-slate-50 dark:hover:bg-navy-800 hover:text-gold-600 transition">
                            <span>{{ __('الإعدادات') }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" stroke-width="2"/></svg>
                        </a>
                        <div class="border-t border-slate-50 dark:border-navy-800 my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center justify-end gap-3 px-4 py-2 text-xs font-bold text-red-500 hover:bg-red-50 dark:hover:bg-navy-800 transition">
                                <span>{{ __('تسجيل الخروج') }}</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7" stroke-width="2"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1">
            @yield('content')
        </main>
    </div>

    @include('layouts.partials._toast')

@unless(request()->routeIs('dashboard.communications', 'dashboard.community') || !\App\Models\Setting::get('ai_chat_enabled', true))
    @include('components.groq-chat')
@endunless

<script>
    function studentLayout() {
        return {
            sidebarOpen: false,
            isRtl: {{ Js::from(app()->getLocale() !== 'en') }},
            sidebarCollapsed: localStorage.getItem('studentSidebarCollapsed') === 'true',
            toggleCollapse() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('studentSidebarCollapsed', this.sidebarCollapsed);
            },
        };
    }

    function qrScanner() {
        return {
            showModal: false,
            statusText: @json(__('وجّه الكاميرا نحو رمز QR الظاهر على تطبيق أوربيت')),
            scanner: null,
            async open() {
                this.showModal = true;
                this.statusText = @json(__('جارِ تشغيل الكاميرا...'));
                await this.$nextTick();
                try {
                    // Laptops only have a front-facing webcam, phones have both -
                    // ask for the device list (this also triggers the permission
                    // prompt) and prefer a rear/back camera when one exists,
                    // instead of hardcoding facingMode: 'environment' which fails
                    // outright on devices with no rear camera.
                    const devices = await Html5Qrcode.getCameras();
                    if (!devices || !devices.length) {
                        this.statusText = @json(__('ما في كاميرا متاحة على هالجهاز.'));
                        return;
                    }
                    const backCamera = devices.find((d) => /back|rear|environment/i.test(d.label));
                    const cameraId = (backCamera || devices[0]).id;

                    this.statusText = @json(__('وجّه الكاميرا نحو رمز QR الظاهر على الجهاز الآخر'));
                    this.scanner = new Html5Qrcode('qr-scanner-reader');
                    await this.scanner.start(
                        cameraId,
                        { fps: 10, qrbox: 220 },
                        (decodedText) => this.onScan(decodedText),
                        () => {}
                    );
                } catch (e) {
                    this.statusText = @json(__('تعذّر الوصول إلى الكاميرا. تأكد إنك سمحت للمتصفح باستخدامها.'));
                }
            },
            async onScan(token) {
                if (!this.scanner) return;
                this.statusText = @json(__('جارِ تسجيل الدخول على الجهاز الآخر...'));
                try {
                    await this.scanner.stop();
                } catch (e) {}
                try {
                    const res = await fetch(`/dashboard/qr-login/${token}/approve`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    });
                    const data = await res.json();
                    this.statusText = res.ok ? (data.message || @json(__('تم تسجيل الدخول بنجاح.'))) : (data.message || @json(__('رمز غير صالح.')));
                } catch (e) {
                    this.statusText = @json(__('حدث خطأ، حاول مرة أخرى.'));
                }
                setTimeout(() => this.close(), 1500);
            },
            async close() {
                this.showModal = false;
                if (this.scanner) {
                    try {
                        await this.scanner.stop();
                    } catch (e) {}
                    this.scanner = null;
                }
            },
        };
    }

    // نبضة XP لمكافأة وقت التصفح الفعلي بالموقع - كل 5 دقائق طالما الصفحة مرئية ونشطة
    (function () {
        function sendHeartbeat() {
            if (document.visibilityState !== 'visible') return;
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            if (!token) return;
            fetch('{{ route('dashboard.xp-heartbeat') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token },
            }).catch(() => {});
        }
        sendHeartbeat();
        setInterval(sendHeartbeat, 5 * 60 * 1000);
    })();
</script>

@include('layouts.partials._deferred-translations')
</body>
</html>
