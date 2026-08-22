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
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" type="image/png">
    <title>{{ __('تسجيل الدخول') }} - Orbit</title>
    <script>
        /* Applied before first paint so there's no flash of the wrong theme. */
        @if(\App\Models\Setting::get('dark_mode_enabled', true))
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        @endif
    </script>
    @vite(['resources/css/app.css'])
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    @include('layouts.partials._brand-styles')
    <style>
        body { font-family: 'Cairo', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-100 dark:bg-navy-950 h-dvh overflow-hidden transition-colors">

    <div class="max-w-6xl mx-auto h-full flex flex-col p-4 sm:p-6 lg:p-10">
        <div class="shrink-0">
            @include('auth.partials._header-toggles')
        </div>

        <div class="flex-1 min-h-0 bg-slate-50 dark:bg-navy-900 rounded-[2.5rem] shadow-2xl shadow-gold-100/40 dark:shadow-none border border-white dark:border-navy-800 p-6 sm:p-10 lg:p-14 grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 transition-colors">

            {{-- ترتيب العنصرين بالـ DOM مقصود: النموذج أولاً ثم لوحة العرض، لأن
            CSS Grid بيعكس ترتيب الأعمدة تلقائياً مع dir="rtl" (أول عنصر
            بالـ DOM بياخد أقصى اليمين مش الشمال) - هيك بالعربي (rtl) لوحة
            العرض تطلع شمال والنموذج يمين (مطابق للتصميم)، وبالإنجليزي (ltr)
            بينعكسوا بشكل متناسق. --}}
            {{-- نموذج تسجيل الدخول --}}
            <div class="w-full max-w-md mx-auto lg:mx-0 order-2 lg:order-1 h-full overflow-y-auto flex flex-col justify-center py-2">
                <h1 class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white mb-2">{{ __('مرحباً بعودتك!') }}</h1>
                <p class="text-slate-400 dark:text-navy-200 mb-6 sm:mb-8 font-medium">{{ __('سجِّل دخولك وأرسل رحلتك نحو فرصتك القادمة') }}</p>

                <div class="space-y-3 mb-6 sm:mb-8">
                    <a href="{{ route('auth.google.redirect') }}" class="w-full bg-white dark:bg-navy-800 border-2 border-slate-100 dark:border-navy-700 py-3.5 rounded-2xl flex items-center justify-center gap-3 font-bold text-slate-600 dark:text-navy-100 hover:bg-slate-50 dark:hover:bg-navy-700 transition">
                        <img src="https://www.svgrepo.com/show/475656/google-color.svg" class="w-5 h-5" alt="Google">
                        {{ __('تسجيل الدخول بواسطة Google') }}
                    </a>
                </div>

                <div class="flex items-center gap-4 mb-6 sm:mb-8">
                    <div class="h-px bg-slate-200 dark:bg-navy-700 flex-1"></div>
                    <span class="text-slate-400 dark:text-navy-300 font-bold text-sm">{{ __('أو') }}</span>
                    <div class="h-px bg-slate-200 dark:bg-navy-700 flex-1"></div>
                </div>

                <form action="{{ route('login') }}" method="POST" class="space-y-4 sm:space-y-5">
                    @csrf
                    <div>
                        <label class="block text-slate-700 dark:text-navy-100 font-bold mb-2 text-sm">{{ __('البريد الإلكتروني') }}</label>
                        <div class="relative">
                            <input type="email" name="email" placeholder="your.email@example.com" class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 border-slate-100 dark:border-navy-700 focus:border-gold-500 rounded-2xl py-3.5 px-5 ps-12 outline-none transition-all font-medium text-left" dir="ltr">
                            <span class="absolute inset-y-0 start-4 flex items-center text-slate-300 dark:text-navy-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            </span>
                        </div>
                        @error('email')
                            <p class="mt-1 text-sm text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-slate-700 dark:text-navy-100 font-bold mb-2 text-sm">{{ __('كلمة المرور') }}</label>
                        <div class="relative" x-data="{ pwShow: false }">
                            <input type="password" :type="pwShow ? 'text' : 'password'" name="password" placeholder="••••••••" class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 border-slate-100 dark:border-navy-700 focus:border-gold-500 rounded-2xl py-3.5 px-5 ps-12 pe-12 outline-none transition-all font-medium text-left" dir="ltr">
                            <span class="absolute inset-y-0 start-4 flex items-center text-slate-300 dark:text-navy-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            </span>
                            <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 end-4 flex items-center text-slate-300 dark:text-navy-400 hover:text-gold-600 transition-colors">
                                <svg x-show="!pwShow" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="pwShow" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-sm text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                        <a href="{{ route('password.request') }}" class="inline-block mt-2 text-gold-600 text-sm font-bold hover:underline">{{ __('نسيت كلمة المرور؟') }}</a>
                    </div>

                    <button type="submit" class="w-full login-gradient text-white font-black py-4 rounded-2xl shadow-xl shadow-gold-200/50 dark:shadow-none hover:scale-[1.02] active:scale-[0.98] transition-all text-lg flex items-center justify-center gap-2">
                        <span>{{ __('تسجيل الدخول') }}</span>
                        <svg class="w-5 h-5 {{ app()->getLocale() === 'en' ? '' : 'rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </button>
                </form>

                <p class="text-center mt-6 text-slate-500 dark:text-navy-200 font-bold text-sm">
                    {{ __('ليس لديك حساب؟') }}
                    <a href="{{ route('register') }}" class="text-gold-600 hover:underline">{{ __('إنشاء حساب جديد') }}</a>
                </p>

                <div x-data="qrLogin()" class="mt-4 text-center">
                    <button type="button" @click="open()" class="w-full border-2 border-slate-100 dark:border-navy-700 rounded-2xl py-3 text-slate-500 dark:text-navy-200 hover:text-gold-600 hover:border-gold-200 font-bold text-sm inline-flex items-center justify-center gap-2 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 12h2M12 8h2v2h-2V8zM4 4h6v6H4V4zm0 10h6v6H4v-6zm10-10h6v6h-6V4z"></path></svg>
                        {{ __('تسجيل الدخول عبر QR') }}
                    </button>

                    <div x-show="showModal" x-cloak style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="close()">
                        <div class="bg-white dark:bg-navy-900 rounded-3xl p-8 max-w-sm w-full text-center">
                            <h3 class="font-black text-lg text-slate-800 dark:text-white mb-1">{{ __('تسجيل الدخول عبر QR') }}</h3>
                            <p class="text-slate-400 dark:text-navy-100/70 text-sm mb-5" x-text="statusText"></p>
                            <div class="flex items-center justify-center bg-slate-50 dark:bg-navy-800 rounded-2xl p-4 mb-4" style="min-height:236px">
                                <div x-ref="qrCanvas" x-show="token" class="flex items-center justify-center"></div>
                                <svg x-show="!token" class="animate-spin h-8 w-8 text-gold-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                            </div>
                            <button type="button" @click="close()" class="text-slate-400 dark:text-navy-100/70 hover:text-slate-600 font-bold text-sm">{{ __('إغلاق') }}</button>
                        </div>
                    </div>
                </div>
            </div>

            @include('auth.partials._branding-panel')
        </div>
    </div>

    <script>
        function qrLogin() {
            return {
                showModal: false,
                token: null,
                pollTimer: null,
                statusText: @json(__('افتح تطبيق أوربيت على جوالك المسجّل دخوله، وامسح الرمز من صفحة "حسابي"')),
                async open() {
                    this.showModal = true;
                    this.token = null;
                    try {
                        const res = await fetch('/api/v1/qr-login/create', { method: 'POST' });
                        const data = await res.json();
                        this.token = data.token;
                        this.$nextTick(() => {
                            try {
                                this.$refs.qrCanvas.innerHTML = '';
                                new QRCode(this.$refs.qrCanvas, { text: this.token, width: 200, height: 200 });
                            } catch (e) {
                                this.statusText = @json(__('تعذّر عرض رمز QR.'));
                            }
                        });
                        this.pollTimer = setInterval(() => this.poll(), 2000);
                    } catch (e) {
                        this.statusText = @json(__('تعذّر إنشاء رمز QR، حاول مرة أخرى.'));
                    }
                },
                async poll() {
                    if (!this.token) return;
                    try {
                        const res = await fetch(`/qr-login/${this.token}/consume`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        });
                        const data = await res.json();
                        if (data.status === 'approved') {
                            clearInterval(this.pollTimer);
                            this.statusText = @json(__('تم تسجيل الدخول! جارِ التحويل...'));
                            window.location.href = data.redirect;
                        } else if (data.status === 'expired') {
                            clearInterval(this.pollTimer);
                            this.statusText = @json(__('انتهت صلاحية الرمز.'));
                        }
                    } catch (e) {
                        // Transient network hiccup - keep polling.
                    }
                },
                close() {
                    this.showModal = false;
                    if (this.pollTimer) clearInterval(this.pollTimer);
                },
            };
        }
    </script>
</body>
</html>
