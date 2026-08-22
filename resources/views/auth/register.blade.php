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
    <title>{{ __('إنشاء حساب جديد') }} - Orbit</title>
    <script>
        /* Applied before first paint so there's no flash of the wrong theme. */
        @if(\App\Models\Setting::get('dark_mode_enabled', true))
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        @endif
    </script>
    @vite(['resources/css/app.css'])
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    {{-- Orbitron: خط شعار Orbit التقني بالضبط متل الشعار الجديد --}}
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap" rel="stylesheet">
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

        <div class="flex-1 min-h-0 bg-slate-50 dark:bg-navy-900 rounded-[2.5rem] shadow-2xl shadow-gold-100/40 dark:shadow-none border border-white dark:border-navy-800 p-5 sm:p-7 lg:p-10 grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-12 transition-colors overflow-hidden">

            {{-- ترتيب العنصرين بالـ DOM مقصود: النموذج أولاً ثم لوحة العرض، لأن
            CSS Grid بيعكس ترتيب الأعمدة تلقائياً مع dir="rtl" - نفس المنطق
            المطبّق بصفحة تسجيل الدخول (شوف auth/login.blade.php). --}}
            {{-- نموذج التسجيل (معالج من 3 خطوات) --}}
            <div class="w-full max-w-md mx-auto lg:mx-0 order-2 lg:order-1 h-full flex flex-col justify-center min-h-0"
                 x-data="{
                    step: 1,
                    name: '{{ old('name', '') }}',
                    email: '{{ old('email', '') }}',
                    country: '{{ old('country', '') }}',
                    field: '{{ old('field', '') }}',
                    gpa: '{{ old('high_school_gpa', '') }}',
                    campaignGift: {{ session('campaign_gift') && $campaignXpGift ? 'true' : 'false' }},
                    password: '',
                    password_confirmation: '',
                    errors: {},

                    serverErrors: @js($errors->toArray()),

                    init() {
                        // Stay on step with errors
                        if (this.hasStepErrors(1)) this.step = 1;
                        else if (this.hasStepErrors(2)) this.step = 2;
                        else if (this.step === 3) this.step = 3;
                    },

                    hasStepErrors(stepNum) {
                        if (stepNum === 1) {
                            return this.serverErrors.name || this.serverErrors.email || this.serverErrors.password || this.serverErrors.password_confirmation;
                        }
                        if (stepNum === 2) {
                            return this.serverErrors.country || this.serverErrors.high_school_gpa;
                        }
                        return false;
                    },

                    validateStep1() {
                        this.errors = {};
                        let valid = true;

                        if (!this.name || this.name.trim().length < 3) {
                            this.errors.name = @js(__('الاسم مطلوب (3 أحرف على الأقل).'));
                            valid = false;
                        }
                        if (!this.email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email)) {
                            this.errors.email = @js(__('البريد الإلكتروني غير صالح.'));
                            valid = false;
                        }
                        if (!this.password || this.password.length < 8) {
                            this.errors.password = @js(__('كلمة المرور يجب أن تكون 8 أحرف على الأقل.'));
                            valid = false;
                        }
                        if (this.password !== this.password_confirmation) {
                            this.errors.password_confirmation = @js(__('كلمة المرور غير متطابقة.'));
                            valid = false;
                        }

                        return valid;
                    },

                    validateStep2() {
                        this.errors = {};
                        if (this.campaignGift && (!this.gpa || this.gpa < 0 || this.gpa > 100)) {
                            this.errors.gpa = {{ Js::from(__('أدخل معدلك بالثانوية العامة (من 100) عشان تحصل على هدية الـ :xp XP.', ['xp' => $campaignXpGift])) }};
                            return false;
                        }
                        return true;
                    },

                    goNext() {
                        if (this.step === 1 && !this.validateStep1()) return;
                        if (this.step === 2 && !this.validateStep2()) return;
                        this.errors = {};
                        this.step++;
                    },

                    goBack() {
                        this.step--;
                        this.errors = {};
                    }
                 }">

                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white mb-1">{{ __('إنشاء حساب جديد') }}</h1>
                <p class="text-slate-400 dark:text-navy-200 mb-3 font-bold text-sm">{{ __('خطوة') }} <span x-text="step"></span> {{ __('من 3') }}</p>

                <div class="w-full bg-slate-200 dark:bg-navy-800 h-2 rounded-full mb-4 flex overflow-hidden">
                    <div class="grad-bg h-full transition-all duration-500" :style="'width: ' + (step * 33.33) + '%'"></div>
                </div>

                @php
                    $step1Error = $errors->has('name') || $errors->has('email') || $errors->has('password') || $errors->has('password_confirmation');
                    $step2Error = $errors->has('country');
                @endphp

                <form action="{{ route('register') }}" method="POST" @submit="if (step < 3) { $event.preventDefault(); goNext(); }">
                    @csrf

                    <!-- STEP 1 -->
                    <div x-show="step === 1" x-cloak>
                        <h2 class="font-black text-slate-800 dark:text-white mb-3 border-e-4 border-gold-600 pe-3">{{ __('المعلومات الأساسية') }}</h2>

                        <div class="space-y-2.5">
                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('الاسم الكامل') }}</label>
                                <input type="text" name="name" x-model="name" placeholder="{{ __('أحمد محمد') }}"
                                    class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 rounded-xl py-2.5 px-5 outline-none transition-all"
                                    :class="(errors.name || serverErrors.name) ? 'border-rose-500' : 'border-slate-100 dark:border-navy-700 focus:border-gold-500'">
                                <p x-show="errors.name" x-text="errors.name" class="mt-1 text-sm text-rose-500 font-medium" x-cloak></p>
                                @error('name')<p class="mt-1 text-sm text-rose-500 font-medium">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('البريد الإلكتروني') }}</label>
                                <input type="email" name="email" x-model="email" placeholder="your.email@example.com"
                                    class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 rounded-xl py-2.5 px-5 outline-none transition-all text-left" dir="ltr"
                                    :class="(errors.email || serverErrors.email) ? 'border-rose-500' : 'border-slate-100 dark:border-navy-700 focus:border-gold-500'">
                                <p x-show="errors.email" x-text="errors.email" class="mt-1 text-sm text-rose-500 font-medium" x-cloak></p>
                                @error('email')<p class="mt-1 text-sm text-rose-500 font-medium">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('كلمة المرور') }}</label>
                                    <div class="relative" x-data="{ pwShow: false }">
                                        <input type="password" :type="pwShow ? 'text' : 'password'" name="password" x-model="password" placeholder="••••••••"
                                            class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 rounded-xl py-2.5 ps-5 pe-11 outline-none transition-all text-left" dir="ltr"
                                            :class="(errors.password || serverErrors.password) ? 'border-rose-500' : 'border-slate-100 dark:border-navy-700 focus:border-gold-500'">
                                        <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 end-3 flex items-center text-slate-300 dark:text-navy-400 hover:text-gold-600 transition-colors">
                                            <svg x-show="!pwShow" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                            <svg x-show="pwShow" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                                            </svg>
                                        </button>
                                    </div>
                                    <p x-show="errors.password" x-text="errors.password" class="mt-1 text-sm text-rose-500 font-medium" x-cloak></p>
                                    @error('password')<p class="mt-1 text-sm text-rose-500 font-medium">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('تأكيد كلمة المرور') }}</label>
                                    <div class="relative" x-data="{ pwShow: false }">
                                        <input type="password" :type="pwShow ? 'text' : 'password'" name="password_confirmation" x-model="password_confirmation" placeholder="••••••••"
                                            class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 rounded-xl py-2.5 ps-5 pe-11 outline-none transition-all text-left" dir="ltr"
                                            :class="(errors.password_confirmation || serverErrors.password_confirmation) ? 'border-rose-500' : 'border-slate-100 dark:border-navy-700 focus:border-gold-500'">
                                        <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 end-3 flex items-center text-slate-300 dark:text-navy-400 hover:text-gold-600 transition-colors">
                                            <svg x-show="!pwShow" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                            <svg x-show="pwShow" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                                            </svg>
                                        </button>
                                    </div>
                                    <p x-show="errors.password_confirmation" x-text="errors.password_confirmation" class="mt-1 text-sm text-rose-500 font-medium" x-cloak></p>
                                    @error('password_confirmation')<p class="mt-1 text-sm text-rose-500 font-medium">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="button" @click="goNext()" class="w-full grad-bg text-white py-3 rounded-2xl font-black shadow-xl shadow-gold-100 dark:shadow-none hover:scale-[1.02] transition">
                                {{ __('التالي') }}
                            </button>
                        </div>
                    </div>

                    <!-- STEP 2 -->
                    <div x-show="step === 2" x-cloak>
                        <h2 class="font-black text-slate-800 dark:text-white mb-3 border-e-4 border-gold-600 pe-3">{{ __('التفاصيل الأكاديمية') }}</h2>

                        <div class="space-y-2.5">
                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('البلد') }}</label>
                                <input type="text" name="country" x-model="country" placeholder="{{ __('السعودية') }}"
                                    class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 rounded-xl py-2.5 px-5 outline-none transition-all"
                                    :class="(errors.country || serverErrors.country) ? 'border-rose-500' : 'border-slate-100 dark:border-navy-700 focus:border-gold-500'">
                                <p x-show="errors.country" x-text="errors.country" class="mt-1 text-sm text-rose-500 font-medium" x-cloak></p>
                                @error('country')<p class="mt-1 text-sm text-rose-500 font-medium">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('مجال الدراسة') }}</label>
                                <input type="text" name="field" x-model="field" placeholder="{{ __('علوم الحاسب') }}"
                                    class="w-full bg-white dark:bg-navy-800 dark:text-white border-2 border-slate-100 dark:border-navy-700 focus:border-gold-500 rounded-xl py-2.5 px-5 outline-none transition-all">
                            </div>

                            <div x-show="campaignGift" x-cloak class="bg-gold-50 dark:bg-navy-800 border-2 border-gold-200 dark:border-gold-600/40 rounded-2xl p-5">
                                <p class="font-black text-gold-700 dark:text-gold-400 mb-3 flex items-center gap-2">
                                    <span>🎁</span>
                                    <span>{{ __('أدخل معدلك بالثانوية العامة واحصل فوراً على :xp XP هدية!', ['xp' => $campaignXpGift]) }}</span>
                                </p>
                                <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('المعدل (من 100)') }}</label>
                                <input type="number" name="high_school_gpa" x-model="gpa" min="0" max="100" step="0.01" placeholder="85.5"
                                    class="w-full bg-white dark:bg-navy-900 border-2 rounded-xl py-2.5 px-5 outline-none transition-all dark:text-white"
                                    :class="(errors.gpa || serverErrors.high_school_gpa) ? 'border-rose-500' : 'border-slate-100 dark:border-navy-700 focus:border-gold-500'">
                                <p x-show="errors.gpa" x-text="errors.gpa" class="mt-1 text-sm text-rose-500 font-medium" x-cloak></p>
                                @error('high_school_gpa')<p class="mt-1 text-sm text-rose-500 font-medium">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="mt-4 flex gap-4">
                            <button type="button" @click="goBack()" class="flex-1 border-2 border-slate-100 dark:border-navy-700 py-3 rounded-2xl font-black text-slate-500 dark:text-navy-200 hover:bg-slate-50 dark:hover:bg-navy-800 transition">
                                {{ __('السابق') }}
                            </button>
                            <button type="button" @click="goNext()" class="flex-[2] grad-bg text-white py-3 rounded-2xl font-black shadow-xl shadow-gold-100 dark:shadow-none hover:scale-[1.02] transition">
                                {{ __('التالي') }}
                            </button>
                        </div>
                    </div>

                    <!-- STEP 3 -->
                    <div x-show="step === 3" x-cloak>
                        <div class="text-center mb-6">
                            <div class="w-20 h-20 bg-green-100 dark:bg-emerald-500/10 text-green-600 dark:text-emerald-400 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                            </div>
                            <h2 class="font-black text-2xl text-slate-800 dark:text-white">{{ __('جاهز للبدء!') }}</h2>
                            <p class="text-slate-400 dark:text-navy-200">{{ __('راجع معلوماتك وابدأ رحلتك الدراسية') }}</p>
                        </div>

                        <div class="bg-white dark:bg-navy-800 rounded-2xl p-6 space-y-3 mb-6 border border-slate-100 dark:border-navy-700">
                            <div class="flex justify-between border-b border-slate-100 dark:border-navy-700 pb-2">
                                <span class="text-slate-400 dark:text-navy-300">{{ __('الاسم:') }}</span>
                                <span class="font-bold text-slate-700 dark:text-white" x-text="name || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="flex justify-between border-b border-slate-100 dark:border-navy-700 pb-2">
                                <span class="text-slate-400 dark:text-navy-300">{{ __('البريد:') }}</span>
                                <span class="font-bold text-slate-700 dark:text-white" x-text="email || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="flex justify-between border-b border-slate-100 dark:border-navy-700 pb-2">
                                <span class="text-slate-400 dark:text-navy-300">{{ __('البلد:') }}</span>
                                <span class="font-bold text-slate-700 dark:text-white" x-text="country || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="flex justify-between" :class="campaignGift ? 'border-b border-slate-100 dark:border-navy-700 pb-2' : ''">
                                <span class="text-slate-400 dark:text-navy-300">{{ __('المجال:') }}</span>
                                <span class="font-bold text-slate-700 dark:text-white" x-text="field || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="flex justify-between" x-show="campaignGift" x-cloak>
                                <span class="text-slate-400 dark:text-navy-300">{{ __('المعدل (هدية :xp XP):', ['xp' => $campaignXpGift]) }}</span>
                                <span class="font-bold text-gold-600 dark:text-gold-400" x-text="gpa || @js(__('غير محدد'))"></span>
                            </div>
                        </div>

                        <div class="mt-4 flex gap-4">
                            <button type="button" @click="goBack()" class="flex-1 border-2 border-slate-100 dark:border-navy-700 py-3 rounded-2xl font-black text-slate-500 dark:text-navy-200 hover:bg-slate-50 dark:hover:bg-navy-800 transition">
                                {{ __('السابق') }}
                            </button>
                            <button type="submit" class="flex-[2] grad-bg text-white py-3 rounded-2xl font-black shadow-xl shadow-gold-100 dark:shadow-none hover:scale-[1.02] transition">
                                {{ __('إنهاء التسجيل') }}
                            </button>
                        </div>
                    </div>
                </form>

                <p class="text-center mt-6 text-slate-500 dark:text-navy-200 font-bold text-sm">
                    {{ __('لديك حساب بالفعل؟') }}
                    <a href="{{ route('login') }}" class="text-gold-600 hover:underline">{{ __('تسجيل الدخول') }}</a>
                </p>
            </div>

            @include('auth.partials._branding-panel')
        </div>
    </div>

</body>
</html>
