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

    <title>{{ __('تسجيل الدخول') }} - Orbit</title>


    <!-- Theme -->
    <script>

        @if(\App\Models\Setting::get('dark_mode_enabled', true))

        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }

        @endif

    </script>


    @vite(['resources/css/app.css'])


    <!-- QR -->
    <script
        defer
        src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js">
    </script>


    <!-- Alpine -->
    <script
        defer
        src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js">
    </script>


    <!-- Cairo -->
    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    <!-- Orbitron: خط شعار Orbit التقني بالضبط متل الشعار الجديد -->
    <link
        href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;800;900&display=swap"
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

            /*
             * flex-start بدل center حتى ما يتوسط الفورم بارتفاع القسم
             * كامل، بس مع padding-top بسيط حتى ينزل شوي عن قسم الصورة
             * (مش ملتصق تماماً بنفس ارتفاعه، ومش متوسط زيادة).
             */
            align-items: flex-start;
            justify-content: center;
            padding-top: 28px;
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
           GOOGLE BUTTON
        ========================================================= */

        .orbit-google {

            width: 100%;

            height: 51px;

            padding: 0 15px;

            display: flex;

            align-items: center;
            justify-content: center;

            gap: 10px;

            border:
                1px solid
                #e0e3e8;

            border-radius: 14px;

            background: #ffffff;

            color: #202b3d;

            font-family: 'Cairo', sans-serif;

            font-size: 12px;

            font-weight: 800;

            text-decoration: none;

            box-shadow:
                0 2px 6px
                rgba(15, 23, 42, 0.035);

            transition: .2s ease;
        }


        .orbit-google:hover {

            background: #fcfcfc;

            border-color: #d3d8df;

            transform: translateY(-1px);
        }


        .orbit-google img {

            width: 20px;
            height: 20px;

            flex-shrink: 0;
        }


        /* =========================================================
           DIVIDER
        ========================================================= */

        .orbit-divider {

            width: 100%;

            margin:
                14px
                0;

            display: flex;

            align-items: center;

            gap: 12px;
        }


        .orbit-divider-line {

            flex: 1;

            height: 1px;

            background: #e2e5e9;
        }


        .orbit-divider-text {

            color: #717b89;

            font-size: 11px;

            font-weight: 700;
        }


        /* =========================================================
           FIELD
        ========================================================= */

        .orbit-field {

            width: 100%;

            margin-bottom: 10px;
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

            height: 48px;

            display: block;

            padding:
                0
                43px;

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


        .orbit-input:focus {

            border-color: #ff7200;

            box-shadow:
                0 0 0 3px
                rgba(255, 114, 0, .08);
        }


        .orbit-input::placeholder {

            color: #a1a9b5;

            font-weight: 500;
        }


        /* =========================================================
           INPUT ICON
        ========================================================= */

        .orbit-input-icon {

            position: absolute;

            left: 14px;

            top: 50%;

            width: 18px;
            height: 18px;

            transform:
                translateY(-50%);

            color: #aab2be;

            pointer-events: none;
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
           FORGOT
        ========================================================= */

        .orbit-forgot {

            display: inline-block;

            margin-top: 3px;

            color: #f47716;

            font-size: 10.5px;

            font-weight: 800;

            text-decoration: none;
        }


        .orbit-forgot:hover {

            text-decoration: underline;
        }


        /* =========================================================
           SUBMIT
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


        .orbit-submit svg {

            width: 18px;
            height: 18px;
        }


        /* =========================================================
           REGISTER
        ========================================================= */

        .orbit-register {

            margin:
                9px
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
           QR
        ========================================================= */

        .orbit-qr {

            width: 100%;

            margin-top: 9px;
        }


        .orbit-qr-button {

            width: 100%;

            height: 49px;

            padding: 0;

            border:
                1px solid
                #dfe3e8;

            border-radius: 12px;

            background: #ffffff;

            color: #303b4d;

            font-family: 'Cairo', sans-serif;

            font-size: 10.5px;

            font-weight: 800;

            display: flex;

            align-items: center;
            justify-content: center;

            gap: 7px;

            cursor: pointer;

            transition: .2s ease;
        }


        .orbit-qr-button:hover {

            color: #f47716;

            border-color: #ffc29a;

            background: #fffaf6;
        }


        .orbit-qr-button svg {

            width: 17px;
            height: 17px;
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

            /*
             * مهم:
             * branding يلتصق باليسار
             */
            padding-left: 0;
        }


        /*
         * إذا كان الـ branding partial يحتوي على عناصر
         * بعرض ثابت، نمنعها من دفعها لليمين.
         */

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


        .dark .orbit-title {

            color: #ffffff;
        }


        .dark .orbit-subtitle {

            color: #a5b0c0;
        }


        .dark .orbit-google,
        .dark .orbit-input,
        .dark .orbit-qr-button {

            background: #172033;

            border-color: #29364a;

            color: #ffffff;
        }


        .dark .orbit-label {

            color: #e5e7eb;
        }


        .dark .orbit-divider-line {

            background: #29364a;
        }


        .dark .orbit-divider-text,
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


            .orbit-subtitle {

                font-size: 10.5px;

                margin-bottom: 13px;
            }


            .orbit-google {

                height: 47px;

                font-size: 11px;
            }


            .orbit-divider {

                margin: 11px 0;
            }


            .orbit-input {

                height: 45px;
            }


            .orbit-field {

                margin-bottom: 8px;
            }


            .orbit-submit {

                height: 49px;
            }


            .orbit-qr-button {

                height: 45px;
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


            .orbit-subtitle {

                font-size: 11px;

                margin-bottom: 16px;
            }


            .orbit-google {

                height: 50px;

                font-size: 11px;
            }


            .orbit-input {

                height: 49px;
            }


            .orbit-submit {

                height: 52px;

                font-size: 13px;
            }


            .orbit-qr-button {

                height: 49px;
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


            .orbit-input {

                padding-left: 40px;
                padding-right: 40px;
            }
        }

    </style>

</head>


<body>


<div class="orbit-page">

    <!-- =========================================================
         MAIN CARD
    ========================================================== -->

    <main class="orbit-card">

        <!-- =====================================================
             BACK TO HOME
             داخل الكارد، أعلى قسم الفورم - بنفس ارتفاع شعار Orbit
             بقسم الصورة تقريباً، مش عايم فوق الكارد كله
        ====================================================== -->

        <a href="{{ url('/') }}" class="orbit-back-home">
            <span>{{ __('العودة للرئيسية') }}</span>
            <svg width="16" height="16" class="{{ app()->getLocale() === 'en' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>

        <!-- =====================================================
             LOGIN
             RTL → RIGHT
        ====================================================== -->

        <section class="orbit-form-side">

            <div class="orbit-form">


                <!-- TITLE -->

                <h1 class="orbit-title">
                    {{ __('مرحباً بعودتك!') }}
                </h1>


                <p class="orbit-subtitle">
                    {{ __('سجِّل دخولك وأرسل رحلتك نحو فرصتك القادمة') }}
                </p>


                <!-- GOOGLE -->

                <a
                    href="{{ route('auth.google.redirect') }}"
                    class="orbit-google"
                >

                    <img
                        src="https://www.svgrepo.com/show/475656/google-color.svg"
                        alt="Google"
                    >

                    <span>
                        {{ __('تسجيل الدخول بواسطة Google') }}
                    </span>

                </a>


                <!-- DIVIDER -->

                <div class="orbit-divider">

                    <div class="orbit-divider-line"></div>

                    <span class="orbit-divider-text">
                        {{ __('أو') }}
                    </span>

                    <div class="orbit-divider-line"></div>

                </div>


                <!-- FORM -->

                <form
                    action="{{ route('login') }}"
                    method="POST"
                >

                    @csrf


                    <!-- EMAIL -->

                    <div class="orbit-field">

                        <label class="orbit-label">
                            {{ __('البريد الإلكتروني') }}
                        </label>


                        <div class="orbit-input-wrap">

                            <input
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="your.email@example.com"
                                class="orbit-input"
                                dir="ltr"
                                autocomplete="email"
                            >


                            <span class="orbit-input-icon">

                                <svg
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                    />

                                </svg>

                            </span>

                        </div>


                        @error('email')

                            <p class="mt-1 text-sm text-red-500 font-medium">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    <!-- PASSWORD -->

                    <div class="orbit-field">

                        <label class="orbit-label">
                            {{ __('كلمة المرور') }}
                        </label>


                        <div
                            class="orbit-input-wrap"
                            x-data="{ pwShow: false }"
                        >

                            <input
                                :type="pwShow ? 'text' : 'password'"
                                name="password"
                                placeholder="••••••••"
                                class="orbit-input"
                                dir="ltr"
                                autocomplete="current-password"
                            >


                            <!-- LOCK -->

                            <span class="orbit-input-icon">

                                <svg
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                    />

                                </svg>

                            </span>


                            <!-- EYE -->

                            <button
                                type="button"
                                @click="pwShow = !pwShow"
                                tabindex="-1"
                                class="orbit-password-button"
                            >

                                <svg
                                    x-show="!pwShow"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                    />

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                    />

                                </svg>


                                <svg
                                    x-show="pwShow"
                                    x-cloak
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >

                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"
                                    />

                                </svg>

                            </button>

                        </div>


                        @error('password')

                            <p class="mt-1 text-sm text-red-500 font-medium">
                                {{ $message }}
                            </p>

                        @enderror


                        <a
                            href="{{ route('password.request') }}"
                            class="orbit-forgot"
                        >
                            {{ __('نسيت كلمة المرور؟') }}
                        </a>

                    </div>


                    <!-- LOGIN -->

                    <button
                        type="submit"
                        class="orbit-submit"
                    >

                        <span>
                            {{ __('تسجيل الدخول') }}
                        </span>


                        <svg
                            class="{{ app()->getLocale() === 'en' ? '' : 'rotate-180' }}"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M14 5l7 7m0 0l-7 7m7-7H3"
                            />

                        </svg>

                    </button>

                </form>


                <!-- REGISTER -->

                <p class="orbit-register">

                    {{ __('ليس لديك حساب؟') }}

                    <a href="{{ route('register') }}">
                        {{ __('إنشاء حساب جديد') }}
                    </a>

                </p>


                <!-- QR -->
                @if(\App\Models\Setting::get('qr_login_enabled', true))
                <div
                    x-data="qrLogin()"
                    class="orbit-qr"
                >

                    <button
                        type="button"
                        @click="open()"
                        class="orbit-qr-button"
                    >

                        <svg
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 12h2M12 8h2v2h-2V8zM4 4h6v6H4V4zm0 10h6v6H4v-6zm10-10h6v6h-6V4z"
                            />

                        </svg>

                        {{ __('تسجيل الدخول عبر QR') }}

                    </button>


                    <!-- QR MODAL -->

                    <div
                        x-show="showModal"
                        x-cloak
                        style="display:none"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                        @click.self="close()"
                    >

                        <div
                            class="bg-white dark:bg-navy-900 rounded-3xl p-8 max-w-sm w-full text-center"
                        >

                            <h3 class="font-black text-lg text-slate-800 dark:text-white mb-1">
                                {{ __('تسجيل الدخول عبر QR') }}
                            </h3>


                            <p
                                class="text-slate-400 dark:text-navy-100/70 text-sm mb-5"
                                x-text="statusText"
                            ></p>


                            <div
                                class="flex items-center justify-center bg-slate-50 dark:bg-navy-800 rounded-2xl p-4 mb-4"
                                style="min-height:236px"
                            >

                                <div
                                    x-ref="qrCanvas"
                                    x-show="token"
                                    class="flex items-center justify-center"
                                ></div>


                                <svg
                                    x-show="!token"
                                    class="animate-spin h-8 w-8 text-gold-500"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >

                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    />

                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                    />

                                </svg>

                            </div>


                            <button
                                type="button"
                                @click="close()"
                                class="text-slate-400 dark:text-navy-100/70 hover:text-slate-600 font-bold text-sm"
                            >
                                {{ __('إغلاق') }}
                            </button>

                        </div>

                    </div>

                </div>
                @endif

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


<!-- =============================================================
     QR LOGIN
============================================================= -->

<script>

    function qrLogin() {

        return {

            showModal: false,

            token: null,

            pollTimer: null,

            statusText: @json(
                __('افتح تطبيق أوربيت على جوالك المسجّل دخوله، وامسح الرمز من صفحة "حسابي"')
            ),


            async open() {

                this.showModal = true;

                this.token = null;


                try {

                    const res = await fetch(
                        '/api/v1/qr-login/create',
                        {
                            method: 'POST'
                        }
                    );


                    const data = await res.json();

                    this.token = data.token;


                    this.$nextTick(() => {

                        try {

                            this.$refs.qrCanvas.innerHTML = '';

                            new QRCode(
                                this.$refs.qrCanvas,
                                {
                                    text: this.token,
                                    width: 200,
                                    height: 200
                                }
                            );

                        } catch (e) {

                            this.statusText =
                                @json(__('تعذّر عرض رمز QR.'));
                        }

                    });


                    this.pollTimer =
                        setInterval(
                            () => this.poll(),
                            2000
                        );


                } catch (e) {

                    this.statusText =
                        @json(__('تعذّر إنشاء رمز QR، حاول مرة أخرى.'));
                }

            },


            async poll() {

                if (!this.token) {
                    return;
                }


                try {

                    const res = await fetch(
                        `/qr-login/${this.token}/consume`,
                        {
                            method: 'POST',

                            headers: {

                                'X-CSRF-TOKEN':
                                    document
                                        .querySelector(
                                            'meta[name="csrf-token"]'
                                        )
                                        .content
                            }
                        }
                    );


                    const data = await res.json();


                    if (data.status === 'approved') {

                        clearInterval(this.pollTimer);

                        this.statusText =
                            @json(__('تم تسجيل الدخول! جارِ التحويل...'));

                        window.location.href =
                            data.redirect;

                    }


                    else if (data.status === 'expired') {

                        clearInterval(this.pollTimer);

                        this.statusText =
                            @json(__('انتهت صلاحية الرمز.'));
                    }


                } catch (e) {

                    /*
                     * Network error.
                     * Continue polling.
                     */

                }

            },


            close() {

                this.showModal = false;


                if (this.pollTimer) {

                    clearInterval(this.pollTimer);

                    this.pollTimer = null;
                }

            }

        };

    }

</script>


</body>
</html>
