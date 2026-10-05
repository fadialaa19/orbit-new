<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">

<head>

    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-H7HBHJX5PF"></script>

    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }

        gtag('js', new Date());
        gtag('config', 'G-H7HBHJX5PF');
    </script>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="{{ csrf_token() }}">

    <link rel="icon"
          href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}"
          type="image/png">

    <title>{{ __('إنشاء حساب جديد') }} - Orbit</title>


    <!-- Theme -->
    <script>

        @if(\App\Models\Setting::get('dark_mode_enabled', true))

        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }

        @endif

    </script>


    @vite(['resources/css/app.css'])


    <!-- Alpine -->
    <script
        defer
        src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js">
    </script>


    <!-- Cairo -->
    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    @include('layouts.partials._brand-styles')


    <style>

        /* =========================================================
           RESET
        ========================================================= */

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }


        html,
        body {
            width: 100%;
            height: 100%;

            margin: 0;
            padding: 0;
        }


        body {
            font-family: 'Cairo', sans-serif;

            background: #f7f8fa;

            overflow: hidden;
        }


        [x-cloak] {
            display: none !important;
        }


        /* =========================================================
           PAGE
        ========================================================= */

        .orbit-page {

            position: relative;

            width: 100vw;
            height: 100dvh;

            min-height: 100dvh;

            padding:
                36px
                5.4vw;

            display: flex;

            align-items: center;
            justify-content: center;

            overflow: hidden;
        }


        /* =========================================================
           BACK TO HOME
        ========================================================= */

        .orbit-back-home {

            position: absolute;

            top: 22px;
            inset-inline-start: 28px;

            z-index: 20;

            display: flex;

            align-items: center;

            gap: 6px;

            color: #5b6472;

            font-family: 'Cairo', sans-serif;

            font-size: 12px;

            font-weight: 800;

            text-decoration: none;
        }

        .orbit-back-home:hover {

            color: #ff7200;
        }

        .dark .orbit-back-home {

            color: #9ca8ba;
        }


        /* =========================================================
           MAIN CARD
        ========================================================= */

        .orbit-card {

            position: relative;

            width: 100%;

            max-width: 1255px;

            height: min(
                900px,
                calc(100dvh - 72px)
            );

            min-height: 570px;

            display: grid;

            /*
             * RTL:
             *
             * أول عمود = يمين
             * ثاني عمود = يسار
             *
             * لذلك:
             * FORM     → RIGHT
             * BRANDING → LEFT
             */

            grid-template-columns:
                minmax(390px, 0.88fr)
                minmax(500px, 1.12fr);

            column-gap: 32px;

            padding:
                27px
                44px
                27px
                40px;

            background: #ffffff;

            border:
                1px solid
                #e4e7eb;

            border-radius: 34px;

            box-shadow:
                0 8px 30px
                rgba(15, 23, 42, 0.055);

            overflow: hidden;
        }


        /* =========================================================
           FORM SIDE
           RIGHT
        ========================================================= */

        .orbit-form-side {

            width: 100%;
            height: 100%;

            min-width: 0;
            min-height: 0;

            display: flex;

            align-items: flex-start;
            justify-content: center;
            padding-top: 14px;

            overflow-y: auto;
        }


        .orbit-form {

            width: 100%;

            max-width: 405px;

            margin: 0 auto;

            display: flex;

            flex-direction: column;

            justify-content: center;
        }


        /* =========================================================
           TITLE
        ========================================================= */

        .orbit-title {

            margin: 0;

            color: #172033;

            font-size: 25px;

            line-height: 1.4;

            font-weight: 900;

            text-align: center;
        }


        .orbit-subtitle {

            margin:
                2px
                0
                17px;

            color: #929aa8;

            font-size: 12px;

            line-height: 1.65;

            font-weight: 600;

            text-align: center;
        }


        /* =========================================================
           STEP PROGRESS
        ========================================================= */

        .orbit-step-label {

            margin: 2px 0 6px;

            color: #929aa8;

            font-size: 12px;

            font-weight: 700;

            text-align: center;
        }

        .orbit-progress {

            width: 100%;

            height: 6px;

            margin-bottom: 10px;

            border-radius: 999px;

            background: #edeff2;

            overflow: hidden;
        }

        .orbit-progress-fill {

            height: 100%;

            border-radius: 999px;

            background: linear-gradient(135deg, #ff7600 0%, #ff6700 100%);

            transition: width .4s ease;
        }

        .dark .orbit-progress {

            background: #1e293b;
        }


        /* =========================================================
           STEP HEADING
        ========================================================= */

        .orbit-step-heading {

            margin: 0 0 8px;

            padding-inline-end: 10px;

            border-inline-end: 4px solid #ff7600;

            color: #172033;

            font-size: 15px;

            font-weight: 900;
        }

        .dark .orbit-step-heading {

            color: #ffffff;
        }


        /* =========================================================
           FIELD
        ========================================================= */

        .orbit-field {

            width: 100%;

            margin-bottom: 7px;
        }


        .orbit-label {

            display: block;

            margin-bottom: 5px;

            color: #263246;

            font-size: 12px;

            line-height: 1.4;

            font-weight: 800;

            text-align: right;
        }


        .orbit-input-wrap {

            position: relative;

            width: 100%;
        }


        .orbit-input {

            width: 100%;

            height: 44px;

            display: block;

            padding: 0 15px;

            border:
                1px solid
                #dfe3e8;

            border-radius: 12px;

            outline: none;

            background: #ffffff;

            color: #172033;

            font-family: 'Cairo', sans-serif;

            font-size: 12px;

            font-weight: 600;

            transition:
                border-color .2s ease,
                box-shadow .2s ease;
        }

        .orbit-input.has-icon {

            padding-right: 43px;
        }


        .orbit-input:focus {

            border-color: #ff7200;

            box-shadow:
                0 0 0 3px
                rgba(255, 114, 0, .08);
        }

        .orbit-input.orbit-input-error {

            border-color: #ef4444;
        }


        .orbit-input::placeholder {

            color: #a1a9b5;

            font-weight: 500;
        }

        .orbit-error-text {

            margin-top: 4px;

            color: #ef4444;

            font-size: 11px;

            font-weight: 700;
        }


        /* =========================================================
           PASSWORD BUTTON
        ========================================================= */

        .orbit-password-button {

            position: absolute;

            right: 13px;

            top: 50%;

            width: 19px;
            height: 19px;

            padding: 0;

            border: 0;

            background: transparent;

            color: #9da6b3;

            transform:
                translateY(-50%);

            display: flex;

            align-items: center;
            justify-content: center;

            cursor: pointer;
        }


        .orbit-password-button:hover {

            color: #ff7200;
        }


        .orbit-password-button svg {

            width: 17px;
            height: 17px;
        }


        /* =========================================================
           BUTTONS
        ========================================================= */

        .orbit-submit {

            width: 100%;

            height: 53px;

            margin-top: 1px;

            border: 0;

            border-radius: 12px;

            background:
                linear-gradient(
                    135deg,
                    #ff7600 0%,
                    #ff6700 100%
                );

            color: #ffffff;

            font-family: 'Cairo', sans-serif;

            font-size: 14px;

            font-weight: 900;

            display: flex;

            align-items: center;
            justify-content: center;

            gap: 8px;

            cursor: pointer;

            box-shadow:
                0 7px 16px
                rgba(255, 105, 0, .18);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .orbit-submit:hover {

            transform: translateY(-1px);

            box-shadow:
                0 10px 20px
                rgba(255, 105, 0, .25);
        }

        .orbit-btn-row {

            display: flex;

            gap: 12px;

            margin-top: 10px;
        }

        .orbit-btn-row .orbit-submit {

            margin-top: 0;
        }

        .orbit-btn-secondary {

            flex: 1;

            height: 53px;

            border: 1px solid #dfe3e8;

            border-radius: 12px;

            background: #ffffff;

            color: #5b6472;

            font-family: 'Cairo', sans-serif;

            font-size: 13px;

            font-weight: 900;

            cursor: pointer;

            transition: background .2s ease;
        }

        .orbit-btn-secondary:hover {

            background: #f7f8fa;
        }

        .dark .orbit-btn-secondary {

            background: #172033;

            border-color: #29364a;

            color: #cbd5e1;
        }

        .dark .orbit-btn-secondary:hover {

            background: #1a2436;
        }


        /* =========================================================
           REGISTER / LOGIN LINK
        ========================================================= */

        .orbit-register {

            margin:
                14px
                0
                0;

            text-align: center;

            color: #737d8c;

            font-size: 10.5px;

            font-weight: 700;
        }


        .orbit-register a {

            color: #f47716;

            font-weight: 900;

            text-decoration: none;
        }


        .orbit-register a:hover {

            text-decoration: underline;
        }


        /* =========================================================
           GIFT BOX (step 2, campaign GPA gift)
        ========================================================= */

        .orbit-gift-box {

            padding: 16px;

            margin-top: 4px;

            border: 2px solid #ffd9b3;

            border-radius: 16px;

            background: #fff6ec;
        }

        .dark .orbit-gift-box {

            background: #172033;

            border-color: rgba(255, 118, 0, .35);
        }

        .orbit-gift-text {

            display: flex;

            align-items: center;

            gap: 8px;

            margin: 0 0 10px;

            color: #b45309;

            font-size: 13px;

            font-weight: 900;
        }

        .dark .orbit-gift-text {

            color: #fbbf24;
        }


        /* =========================================================
           STEP 3: SUCCESS + SUMMARY
        ========================================================= */

        .orbit-success-icon {

            width: 50px;
            height: 50px;

            margin: 0 auto 8px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 999px;

            background: #dcfce7;

            color: #16a34a;
        }

        .dark .orbit-success-icon {

            background: rgba(34, 197, 94, .12);

            color: #4ade80;
        }

        .orbit-success-icon svg {

            width: 26px;
            height: 26px;
        }

        .orbit-summary {

            margin: 10px 0;

            padding: 12px 14px;

            border: 1px solid #eceef1;

            border-radius: 16px;

            background: #f9fafb;
        }

        .dark .orbit-summary {

            background: #172033;

            border-color: #29364a;
        }

        .orbit-summary-row {

            display: flex;

            align-items: center;
            justify-content: space-between;

            padding: 5px 0;

            border-bottom: 1px solid #eceef1;

            font-size: 12px;
        }

        .dark .orbit-summary-row {

            border-color: #29364a;
        }

        .orbit-summary-row:last-child {

            border-bottom: 0;
        }

        .orbit-summary-label {

            color: #929aa8;

            font-weight: 700;
        }

        .orbit-summary-value {

            color: #172033;

            font-weight: 900;
        }

        .dark .orbit-summary-value {

            color: #ffffff;
        }


        /* =========================================================
           BRANDING SIDE
           LEFT
        ========================================================= */

        .orbit-branding-side {

            width: 100%;
            height: 100%;

            min-width: 0;
            min-height: 0;

            display: flex;

            align-items: center;
            justify-content: flex-start;

            padding-left: 0;
        }


        .orbit-branding-side > * {

            max-width: 100%;
        }


        /* =========================================================
           DARK MODE
        ========================================================= */

        .dark body {

            background: #080d17;
        }


        .dark .orbit-card {

            background: #101827;

            border-color: #1e293b;

            box-shadow: none;
        }


        .dark .orbit-title,
        .dark .orbit-summary-value {

            color: #ffffff;
        }


        .dark .orbit-subtitle,
        .dark .orbit-step-label {

            color: #a5b0c0;
        }


        .dark .orbit-input {

            background: #172033;

            border-color: #29364a;

            color: #ffffff;
        }


        .dark .orbit-label {

            color: #e5e7eb;
        }


        .dark .orbit-register {

            color: #9ca8ba;
        }


        /* =========================================================
           DESKTOP 1400px+
        ========================================================= */

        @media (min-width: 1200px) {

            .orbit-page {

                padding:
                    36px
                    5.4vw;
            }


            .orbit-card {

                width: 1255px;

                height:
                    min(
                        900px,
                        calc(100dvh - 72px)
                    );

                padding:
                    27px
                    44px
                    27px
                    40px;
            }


            .orbit-form {

                max-width: 405px;
            }
        }


        /* =========================================================
           LAPTOP
        ========================================================= */

        @media
        (min-width: 1024px)
        and
        (max-width: 1199px) {

            .orbit-page {

                padding:
                    32px
                    20px;
            }


            .orbit-card {

                height:
                    calc(100dvh - 64px);

                min-height: 560px;

                padding:
                    24px
                    30px;

                column-gap: 18px;

                grid-template-columns:
                    minmax(330px, .88fr)
                    minmax(420px, 1.12fr);
            }


            .orbit-form {

                max-width: 365px;
            }


            .orbit-title {

                font-size: 22px;
            }


            .orbit-input {

                height: 45px;
            }


            .orbit-submit,
            .orbit-btn-secondary {

                height: 49px;
            }
        }


        /* =========================================================
           TABLET
        ========================================================= */

        @media (max-width: 1023px) {

            body {

                overflow: auto;
            }


            .orbit-page {

                width: 100%;

                height: auto;

                min-height: 100dvh;

                padding: 32px 15px;

                overflow: visible;
            }


            .orbit-card {

                width: 100%;

                height: auto;

                min-height: 0;

                max-height: none;

                display: flex;

                flex-direction: column;

                gap: 30px;

                padding: 30px 24px;

                overflow: visible;
            }


            .orbit-form-side {

                order: 1;

                height: auto;

                overflow-y: visible;
            }


            .orbit-branding-side {

                order: 2;

                height: auto;

                min-height: 350px;

                justify-content: center;
            }


            .orbit-form {

                max-width: 520px;
            }
        }


        /* =========================================================
           MOBILE
        ========================================================= */

        @media (max-width: 640px) {

            .orbit-page {

                padding:
                    24px
                    10px;
            }


            .orbit-card {

                padding:
                    24px
                    17px;

                border-radius: 23px;

                gap: 25px;
            }


            .orbit-title {

                font-size: 21px;
            }


            .orbit-input {

                height: 49px;
            }


            .orbit-submit,
            .orbit-btn-secondary {

                height: 52px;

                font-size: 13px;
            }


            .orbit-branding-side {

                min-height: 270px;
            }
        }


        /* =========================================================
           VERY SMALL MOBILE
        ========================================================= */

        @media (max-width: 380px) {

            .orbit-card {

                padding:
                    20px
                    14px;
            }


            .orbit-title {

                font-size: 19px;
            }
        }

        .orbit-consent { display:flex; align-items:flex-start; gap:10px; margin:16px 0 8px; color:#263246; font-size:12px; line-height:1.9; }
        .orbit-consent input { margin-top:5px; accent-color:#ff7200; }
        .orbit-policy-link { color:#c2410c; text-decoration:underline; font-weight:800; }
        .orbit-policy-dialog { position:fixed; inset:0; margin:auto; width:min(760px, calc(100% - 32px)); max-height:calc(100dvh - 40px); padding:0; border:1px solid #e4e7eb; border-radius:20px; background:#fff; color:#263246; }
        @media (min-width:768px) {
            .orbit-policy-dialog { width:50vw; max-width:50vw; }
        }
        .orbit-policy-dialog::backdrop { background:rgba(15,23,42,.65); }
        .orbit-policy-header { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:20px; border-bottom:1px solid #e4e7eb; }
        .orbit-policy-header h2 { margin:0; font-size:18px; font-weight:900; }
        .orbit-policy-header button { padding:8px 12px; border-radius:8px; }
        .orbit-policy-content { padding:24px; max-height:calc(100dvh - 160px); overflow-y:auto; font-size:14px; line-height:2; }
        .orbit-policy-content section { margin-top:24px; }
        .orbit-policy-content .policy-title { color:#c2410c; font-weight:900; margin-bottom:8px; }
        .dark .orbit-consent { color:#cbd5e1; }
        .dark .orbit-policy-dialog { background:#172033; color:#cbd5e1; border-color:#29364a; }
        .dark .orbit-policy-header { border-color:#29364a; }
        .dark .orbit-policy-link, .dark .orbit-policy-content .policy-title { color:#fb923c; }
    </style>

    @include('layouts.partials._localization')
</head>


<body>
<div style="position:fixed;top:16px;inset-inline-end:24px;z-index:80">
    @include('layouts.partials._language-toggle')
</div>


<div class="orbit-page">

    <!-- =========================================================
         MAIN CARD
    ========================================================== -->

    <main class="orbit-card">

        <!-- =====================================================
             BACK TO HOME
        ====================================================== -->

        <a href="{{ url('/') }}" class="orbit-back-home">
            <span>{{ __('العودة للرئيسية') }}</span>
            <svg width="16" height="16" class="{{ app()->getLocale() === 'en' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>

        <!-- =====================================================
             REGISTER (3-step wizard)
             RTL → RIGHT
        ====================================================== -->

        <section class="orbit-form-side">

            <div class="orbit-form"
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
                        if (this.hasStepErrors(1)) this.step = 1;
                        else if (this.hasStepErrors(2)) this.step = 2;
                        else if (this.serverErrors.privacy_policy_accepted) this.step = 3;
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

                <!-- TITLE -->

                <h1 class="orbit-title">{{ __('إنشاء حساب جديد') }}</h1>
                <p class="orbit-step-label">{{ __('خطوة') }} <span x-text="step"></span> {{ __('من 3') }}</p>

                <div class="orbit-progress">
                    <div class="orbit-progress-fill" :style="'width: ' + (step * 33.33) + '%'"></div>
                </div>

                <form action="{{ route('register') }}" method="POST" @submit="if (step < 3) { $event.preventDefault(); goNext(); }">
                    @csrf

                    <!-- STEP 1 -->
                    <div x-show="step === 1" x-cloak>
                        <h2 class="orbit-step-heading">{{ __('المعلومات الأساسية') }}</h2>

                        <div class="orbit-field">
                            <label class="orbit-label">{{ __('الاسم الكامل') }}</label>
                            <input type="text" name="name" x-model="name" placeholder="{{ __('أحمد محمد') }}"
                                   class="orbit-input" :class="(errors.name || serverErrors.name) ? 'orbit-input-error' : ''">
                            <p x-show="errors.name" x-text="errors.name" class="orbit-error-text" x-cloak></p>
                            @error('name')<p class="orbit-error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="orbit-field">
                            <label class="orbit-label">{{ __('البريد الإلكتروني') }}</label>
                            <input type="email" name="email" x-model="email" placeholder="your.email@example.com" dir="ltr"
                                   class="orbit-input" :class="(errors.email || serverErrors.email) ? 'orbit-input-error' : ''">
                            <p x-show="errors.email" x-text="errors.email" class="orbit-error-text" x-cloak></p>
                            @error('email')<p class="orbit-error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="orbit-field">
                            <label class="orbit-label">{{ __('كلمة المرور') }}</label>
                            <div class="orbit-input-wrap" x-data="{ pwShow: false }">
                                <input :type="pwShow ? 'text' : 'password'" name="password" x-model="password" placeholder="••••••••" dir="ltr"
                                       class="orbit-input has-icon" :class="(errors.password || serverErrors.password) ? 'orbit-input-error' : ''">
                                <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="orbit-password-button">
                                    <svg x-show="!pwShow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="pwShow" x-cloak fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"/>
                                    </svg>
                                </button>
                            </div>
                            <p x-show="errors.password" x-text="errors.password" class="orbit-error-text" x-cloak></p>
                            @error('password')<p class="orbit-error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="orbit-field">
                            <label class="orbit-label">{{ __('تأكيد كلمة المرور') }}</label>
                            <div class="orbit-input-wrap" x-data="{ pwShow: false }">
                                <input :type="pwShow ? 'text' : 'password'" name="password_confirmation" x-model="password_confirmation" placeholder="••••••••" dir="ltr"
                                       class="orbit-input has-icon" :class="(errors.password_confirmation || serverErrors.password_confirmation) ? 'orbit-input-error' : ''">
                                <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="orbit-password-button">
                                    <svg x-show="!pwShow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="pwShow" x-cloak fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"/>
                                    </svg>
                                </button>
                            </div>
                            <p x-show="errors.password_confirmation" x-text="errors.password_confirmation" class="orbit-error-text" x-cloak></p>
                            @error('password_confirmation')<p class="orbit-error-text">{{ $message }}</p>@enderror
                        </div>

                        <button type="button" @click="goNext()" class="orbit-submit" style="margin-top: 8px;">
                            <span>{{ __('التالي') }}</span>
                        </button>
                    </div>

                    <!-- STEP 2 -->
                    <div x-show="step === 2" x-cloak>
                        <h2 class="orbit-step-heading">{{ __('التفاصيل الأكاديمية') }}</h2>

                        <div class="orbit-field">
                            <label class="orbit-label">{{ __('البلد') }}</label>
                            <input type="text" name="country" x-model="country" placeholder="{{ __('السعودية') }}"
                                   class="orbit-input" :class="(errors.country || serverErrors.country) ? 'orbit-input-error' : ''">
                            <p x-show="errors.country" x-text="errors.country" class="orbit-error-text" x-cloak></p>
                            @error('country')<p class="orbit-error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="orbit-field">
                            <label class="orbit-label">{{ __('مجال الدراسة') }}</label>
                            <input type="text" name="field" x-model="field" placeholder="{{ __('علوم الحاسب') }}" class="orbit-input">
                        </div>

                        <div x-show="campaignGift" x-cloak class="orbit-gift-box">
                            <p class="orbit-gift-text">
                                <span>🎁</span>
                                <span>{{ __('أدخل معدلك بالثانوية العامة واحصل فوراً على :xp XP هدية!', ['xp' => $campaignXpGift]) }}</span>
                            </p>
                            <label class="orbit-label">{{ __('المعدل (من 100)') }}</label>
                            <input type="number" name="high_school_gpa" x-model="gpa" min="0" max="100" step="0.01" placeholder="85.5"
                                   class="orbit-input" :class="(errors.gpa || serverErrors.high_school_gpa) ? 'orbit-input-error' : ''">
                            <p x-show="errors.gpa" x-text="errors.gpa" class="orbit-error-text" x-cloak></p>
                            @error('high_school_gpa')<p class="orbit-error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="orbit-btn-row">
                            <button type="button" @click="goBack()" class="orbit-btn-secondary">{{ __('السابق') }}</button>
                            <button type="button" @click="goNext()" class="orbit-submit" style="flex: 2;">
                                <span>{{ __('التالي') }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- STEP 3 -->
                    <div x-show="step === 3" x-cloak>
                        <div style="text-align: center;">
                            <div class="orbit-success-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <h2 class="orbit-step-heading" style="border: 0; padding: 0; text-align: center; font-size: 20px;">{{ __('جاهز للبدء!') }}</h2>
                            <p class="orbit-subtitle" style="margin-top: 4px;">{{ __('راجع معلوماتك وابدأ رحلتك الدراسية') }}</p>
                        </div>

                        <div class="orbit-summary">
                            <div class="orbit-summary-row">
                                <span class="orbit-summary-label">{{ __('الاسم:') }}</span>
                                <span class="orbit-summary-value" x-text="name || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="orbit-summary-row">
                                <span class="orbit-summary-label">{{ __('البريد:') }}</span>
                                <span class="orbit-summary-value" x-text="email || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="orbit-summary-row">
                                <span class="orbit-summary-label">{{ __('البلد:') }}</span>
                                <span class="orbit-summary-value" x-text="country || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="orbit-summary-row">
                                <span class="orbit-summary-label">{{ __('المجال:') }}</span>
                                <span class="orbit-summary-value" x-text="field || @js(__('غير محدد'))"></span>
                            </div>
                            <div class="orbit-summary-row" x-show="campaignGift" x-cloak>
                                <span class="orbit-summary-label">{{ __('المعدل (هدية :xp XP):', ['xp' => $campaignXpGift]) }}</span>
                                <span class="orbit-summary-value" x-text="gpa || @js(__('غير محدد'))"></span>
                            </div>
                        </div>

                        <div class="orbit-consent">
                            <input type="checkbox" id="privacy_policy_accepted" name="privacy_policy_accepted"
                                   value="1" required :disabled="step !== 3"
                                   @checked(old('privacy_policy_accepted') == '1')
                                   @if($errors->has('privacy_policy_accepted')) aria-invalid="true" aria-describedby="privacy-policy-error" @endif>
                            <div>
                                <label for="privacy_policy_accepted">{{ app()->getLocale() === 'en' ? 'I agree to the privacy policy and terms of use.' : 'أوافق على سياسة الخصوصية وشروط الاستخدام.' }}</label>
                                <button type="button" class="orbit-policy-link" @click="$refs.privacyPolicy.showModal()" aria-haspopup="dialog">
                                    {{ app()->getLocale() === 'en' ? 'Read the policy' : 'عرض السياسات' }}
                                </button>
                            </div>
                        </div>
                        @error('privacy_policy_accepted')
                            <p id="privacy-policy-error" class="orbit-error-text" role="alert">{{ $message }}</p>
                        @enderror
                        <div class="orbit-btn-row">
                            <button type="button" @click="goBack()" class="orbit-btn-secondary">{{ __('السابق') }}</button>
                            <button type="submit" class="orbit-submit" style="flex: 2;">
                                <span>{{ __('إنهاء التسجيل') }}</span>
                            </button>
                        </div>
                    </div>
                </form>

                <dialog x-ref="privacyPolicy" class="orbit-policy-dialog" aria-labelledby="privacy-policy-title">
                    <div class="orbit-policy-header">
                        <h2 id="privacy-policy-title">{{ __('سياسة الخصوصية وشروط الاستخدام') }}</h2>
                        <button type="button" @click="$refs.privacyPolicy.close()" autofocus>
                            {{ app()->getLocale() === 'en' ? 'Close' : 'إغلاق' }}
                        </button>
                    </div>
                    <article class="orbit-policy-content">
                        <p>{{ app()->getLocale() === 'en' ? 'Last updated: September 2026' : 'آخر تحديث: سبتمبر 2026' }}</p>
                        @include('guest.partials.privacy-policy-content')
                    </article>
                </dialog>
                <!-- LOGIN LINK -->

                <p class="orbit-register">
                    {{ __('لديك حساب بالفعل؟') }}
                    <a href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a>
                </p>

            </div>

        </section>


        <!-- =====================================================
             BRANDING
             LEFT
        ====================================================== -->

        <section class="orbit-branding-side">

            @include('auth.partials._branding-panel')

        </section>


    </main>

</div>


</body>
</html>
