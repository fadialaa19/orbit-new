<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">

<head>
    <!-- Google tag (gtag.js) -->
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon"
          href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}"
          type="image/png">

    <title>{{ __('تسجيل الدخول') }} - Orbit</title>

    <script>
        /* Prevent theme flash */
        @if(\App\Models\Setting::get('dark_mode_enabled', true))
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        @endif
    </script>

    @vite(['resources/css/app.css'])

    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    @include('layouts.partials._brand-styles')

    <style>
        /* =========================================================
           BASE
        ========================================================= */

        html,
        body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Cairo', sans-serif;
            overflow: hidden;
        }

        [x-cloak] {
            display: none !important;
        }

        /* =========================================================
           PAGE
        ========================================================= */

        .login-page {
            width: 100%;
            height: 100dvh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 22px;
            box-sizing: border-box;
            overflow: hidden;
        }

        .login-wrapper {
            width: min(1250px, 100%);
            height: min(900px, calc(100dvh - 44px));
            min-height: 620px;

            display: flex;
            flex-direction: column;

            box-sizing: border-box;
        }

        /* =========================================================
           HEADER
        ========================================================= */

        .login-header {
            flex: 0 0 auto;
            height: 52px;

            display: flex;
            align-items: center;
            justify-content: flex-end;

            margin-bottom: 8px;
        }

        /* =========================================================
           MAIN CARD
        ========================================================= */

        .login-card {
            flex: 1;
            min-height: 0;

            width: 100%;

            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(420px, 0.88fr);

            gap: 50px;

            padding: 46px 48px;

            background: #fdfdfd;

            border: 1px solid rgba(226, 232, 240, 0.9);

            border-radius: 34px;

            box-shadow:
                0 25px 60px rgba(15, 23, 42, 0.08),
                0 5px 20px rgba(15, 23, 42, 0.035);

            overflow: hidden;

            box-sizing: border-box;
        }

        /* =========================================================
           LOGIN SIDE
        ========================================================= */

        .login-form-side {
            min-width: 0;
            height: 100%;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-form-container {
            width: 100%;
            max-width: 425px;

            display: flex;
            flex-direction: column;
            justify-content: center;

            margin-inline: auto;
        }

        .login-title {
            margin: 0 0 3px;

            font-size: clamp(24px, 2vw, 30px);
            line-height: 1.45;
            font-weight: 900;

            color: #172033;
        }

        .login-description {
            margin: 0 0 20px;

            font-size: 14px;
            line-height: 1.7;
            font-weight: 600;

            color: #94a3b8;
        }

        /* =========================================================
           GOOGLE BUTTON
        ========================================================= */

        .google-login-btn {
            width: 100%;
            height: 56px;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;

            border-radius: 15px;

            background: #ffffff;

            border: 1px solid #e5e7eb;

            color: #273449;

            font-size: 14px;
            font-weight: 800;

            box-shadow:
                0 3px 8px rgba(15, 23, 42, 0.035);

            transition:
                background-color .2s ease,
                border-color .2s ease,
                transform .2s ease,
                box-shadow .2s ease;
        }

        .google-login-btn:hover {
            background: #fafafa;
            border-color: #d7dce3;

            transform: translateY(-1px);

            box-shadow:
                0 6px 14px rgba(15, 23, 42, 0.07);
        }

        .google-login-btn img {
            width: 21px;
            height: 21px;
            flex: 0 0 21px;
        }

        /* =========================================================
           DIVIDER
        ========================================================= */

        .login-divider {
            width: 100%;

            display: flex;
            align-items: center;
            gap: 14px;

            margin: 18px 0;
        }

        .login-divider-line {
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }

        .login-divider-text {
            color: #94a3b8;
            font-size: 13px;
            font-weight: 700;
        }

        /* =========================================================
           FORM
        ========================================================= */

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .login-field {
            width: 100%;
        }

        .login-label {
            display: block;

            margin-bottom: 7px;

            color: #273449;

            font-size: 13px;
            line-height: 1.5;
            font-weight: 800;
        }

        .login-input-wrapper {
            position: relative;
            width: 100%;
        }

        .login-input {
            width: 100%;
            height: 55px;

            box-sizing: border-box;

            padding-top: 0;
            padding-bottom: 0;
            padding-left: 48px;
            padding-right: 48px;

            border-radius: 14px;

            border: 1px solid #e1e5eb;

            background: #ffffff;

            outline: none;

            color: #172033;

            font-family: 'Cairo', sans-serif;
            font-size: 13px;
            font-weight: 600;

            transition:
                border-color .2s ease,
                box-shadow .2s ease;
        }

        .login-input::placeholder {
            color: #a8b0bd;
            font-weight: 500;
        }

        .login-input:focus {
            border-color: #ff7300;

            box-shadow:
                0 0 0 3px rgba(255, 115, 0, 0.08);
        }

        .login-input-icon {
            position: absolute;

            top: 50%;
            left: 17px;

            width: 19px;
            height: 19px;

            transform: translateY(-50%);

            color: #aeb7c3;

            pointer-events: none;
        }

        .password-toggle {
            position: absolute;

            top: 50%;
            right: 16px;

            width: 22px;
            height: 22px;

            padding: 0;
            margin: 0;

            border: 0;
            background: transparent;

            transform: translateY(-50%);

            color: #aeb7c3;

            cursor: pointer;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: #ff7300;
        }

        .password-toggle svg {
            width: 19px;
            height: 19px;
        }

        /* =========================================================
           FORGOT PASSWORD
        ========================================================= */

        .forgot-password {
            display: inline-block;

            margin-top: 7px;

            color: #f36f0b;

            font-size: 12px;
            font-weight: 800;

            text-decoration: none;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        /* =========================================================
           LOGIN BUTTON
        ========================================================= */

        .login-submit {
            width: 100%;
            height: 56px;

            margin-top: 2px;

            border: none;
            border-radius: 14px;

            background: linear-gradient(
                135deg,
                #ff7100 0%,
                #ff6500 100%
            );

            color: #ffffff;

            font-family: 'Cairo', sans-serif;
            font-size: 15px;
            font-weight: 900;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            cursor: pointer;

            box-shadow:
                0 8px 18px rgba(255, 105, 0, 0.18);

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                filter .2s ease;
        }

        .login-submit:hover {
            transform: translateY(-1px);

            box-shadow:
                0 11px 23px rgba(255, 105, 0, 0.25);

            filter: brightness(1.02);
        }

        .login-submit:active {
            transform: translateY(1px);
        }

        .login-submit svg {
            width: 19px;
            height: 19px;
        }

        /* =========================================================
           REGISTER
        ========================================================= */

        .register-text {
            margin: 14px 0 0;

            text-align: center;

            color: #7d8797;

            font-size: 12px;
            font-weight: 700;
        }

        .register-text a {
            color: #f36f0b;
            font-weight: 900;
            text-decoration: none;
        }

        .register-text a:hover {
            text-decoration: underline;
        }

        /* =========================================================
           QR BUTTON
        ========================================================= */

        .qr-login-wrapper {
            width: 100%;
            margin-top: 14px;
        }

        .qr-login-btn {
            width: 100%;
            height: 50px;

            border-radius: 13px;

            border: 1px solid #e3e7ec;

            background: #ffffff;

            color: #687386;

            font-family: 'Cairo', sans-serif;
            font-size: 12px;
            font-weight: 800;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;

            cursor: pointer;

            transition:
                color .2s ease,
                border-color .2s ease,
                background-color .2s ease;
        }

        .qr-login-btn:hover {
            color: #f36f0b;
            border-color: #ffc99f;
            background: #fffaf6;
        }

        .qr-login-btn svg {
            width: 17px;
            height: 17px;
        }

        /* =========================================================
           BRANDING SIDE
        ========================================================= */

        .branding-side {
            min-width: 0;
            min-height: 0;

            height: 100%;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* =========================================================
           DARK MODE
        ========================================================= */

        .dark .login-card {
            background: #101827;
            border-color: #1e293b;

            box-shadow: none;
        }

        .dark .login-title {
            color: #ffffff;
        }

        .dark .login-description {
            color: #aebbd0;
        }

        .dark .google-login-btn,
        .dark .login-input,
        .dark .qr-login-btn {
            background: #172033;
            border-color: #273449;
            color: #ffffff;
        }

        .dark .google-login-btn:hover {
            background: #1c283c;
        }

        .dark .login-label {
            color: #e5e7eb;
        }

        .dark .login-input::placeholder {
            color: #718096;
        }

        .dark .login-divider-line {
            background: #273449;
        }

        .dark .login-divider-text,
        .dark .register-text {
            color: #9aa8bd;
        }

        .dark .qr-login-btn:hover {
            background: #1b2638;
        }

        /* =========================================================
           LARGE DESKTOP
        ========================================================= */

        @media (min-width: 1440px) {

            .login-page {
                padding: 26px;
            }

            .login-wrapper {
                width: min(1350px, 100%);
                height: min(900px, calc(100dvh - 52px));
            }

            .login-card {
                grid-template-columns: minmax(0, 1.03fr) minmax(440px, .97fr);
                gap: 60px;
                padding: 52px 58px;
            }

            .login-form-container {
                max-width: 450px;
            }
        }

        /* =========================================================
           LAPTOP
        ========================================================= */

        @media (min-width: 1024px) and (max-width: 1279px) {

            .login-page {
                padding: 16px;
            }

            .login-wrapper {
                height: calc(100dvh - 32px);
                min-height: 580px;
            }

            .login-card {
                gap: 30px;
                padding: 34px 36px;
                grid-template-columns: minmax(0, 1fr) minmax(390px, .92fr);
            }

            .login-title {
                font-size: 25px;
            }

            .login-description {
                margin-bottom: 15px;
            }

            .google-login-btn {
                height: 51px;
            }

            .login-input {
                height: 51px;
            }

            .login-submit {
                height: 52px;
            }

            .qr-login-btn {
                height: 47px;
            }
        }

        /* =========================================================
           TABLET / MOBILE
        ========================================================= */

        @media (max-width: 1023px) {

            body {
                overflow: auto;
            }

            .login-page {
                min-height: 100dvh;
                height: auto;

                padding: 15px;

                overflow: visible;

                align-items: flex-start;
            }

            .login-wrapper {
                width: 100%;
                height: auto;
                min-height: 0;
            }

            .login-header {
                height: auto;
                min-height: 45px;
                margin-bottom: 10px;
            }

            .login-card {
                height: auto;
                min-height: 0;

                display: flex;
                flex-direction: column;

                gap: 25px;

                padding: 30px 24px;

                border-radius: 27px;

                overflow: visible;
            }

            .login-form-side {
                order: 1;
                height: auto;
            }

            .login-form-container {
                max-width: 520px;
            }

            .branding-side {
                order: 2;
                height: auto;
                min-height: 300px;
            }
        }

        /* =========================================================
           MOBILE
        ========================================================= */

        @media (max-width: 640px) {

            .login-page {
                padding: 10px;
            }

            .login-card {
                padding: 24px 18px;

                border-radius: 22px;

                gap: 22px;
            }

            .login-title {
                font-size: 22px;
            }

            .login-description {
                font-size: 12px;
                margin-bottom: 16px;
            }

            .google-login-btn {
                height: 51px;
                font-size: 12px;
            }

            .login-divider {
                margin: 15px 0;
            }

            .login-input {
                height: 51px;
                font-size: 12px;
            }

            .login-label {
                font-size: 12px;
            }

            .login-submit {
                height: 52px;
                font-size: 14px;
            }

            .register-text {
                font-size: 11px;
            }

            .qr-login-btn {
                height: 48px;
                font-size: 11px;
            }

            .branding-side {
                min-height: 250px;
            }
        }

        /* =========================================================
           VERY SMALL MOBILE
        ========================================================= */

        @media (max-width: 380px) {

            .login-card {
                padding: 21px 15px;
            }

            .login-title {
                font-size: 20px;
            }

            .login-description {
                font-size: 11px;
            }

            .login-input {
                padding-left: 43px;
                padding-right: 43px;
            }

            .login-input-icon {
                left: 14px;
            }

            .password-toggle {
                right: 13px;
            }
        }
    </style>
</head>

<body class="bg-slate-100 dark:bg-navy-950 transition-colors">

    <div class="login-page">

        <div class="login-wrapper">

            <!-- Header -->
            <div class="login-header">
                @include('auth.partials._header-toggles')
            </div>


            <!-- Main Login Card -->
            <main class="login-card">

                <!-- =====================================================
                     BRANDING / IMAGE SIDE
                     RTL = LEFT
                ====================================================== -->

                <div class="branding-side">
                    @include('auth.partials._branding-panel')
                </div>


                <!-- =====================================================
                     LOGIN FORM SIDE
                     RTL = RIGHT
                ====================================================== -->

                <div class="login-form-side">

                    <div class="login-form-container">

                        <!-- Title -->
                        <h1 class="login-title">
                            {{ __('مرحباً بعودتك!') }}
                        </h1>

                        <p class="login-description">
                            {{ __('سجِّل دخولك وأرسل رحلتك نحو فرصتك القادمة') }}
                        </p>


                        <!-- Google Login -->
                        <a
                            href="{{ route('auth.google.redirect') }}"
                            class="google-login-btn"
                        >
                            <img
                                src="https://www.svgrepo.com/show/475656/google-color.svg"
                                alt="Google"
                            >

                            <span>
                                {{ __('تسجيل الدخول بواسطة Google') }}
                            </span>
                        </a>


                        <!-- Divider -->
                        <div class="login-divider">

                            <div class="login-divider-line"></div>

                            <span class="login-divider-text">
                                {{ __('أو') }}
                            </span>

                            <div class="login-divider-line"></div>

                        </div>


                        <!-- Login Form -->
                        <form
                            action="{{ route('login') }}"
                            method="POST"
                            class="login-form"
                        >

                            @csrf


                            <!-- Email -->
                            <div class="login-field">

                                <label class="login-label">
                                    {{ __('البريد الإلكتروني') }}
                                </label>

                                <div class="login-input-wrapper">

                                    <input
                                        type="email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        placeholder="your.email@example.com"
                                        class="login-input"
                                        dir="ltr"
                                        autocomplete="email"
                                    >

                                    <span class="login-input-icon">

                                        <svg
                                            width="100%"
                                            height="100%"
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


                            <!-- Password -->
                            <div class="login-field">

                                <label class="login-label">
                                    {{ __('كلمة المرور') }}
                                </label>

                                <div
                                    class="login-input-wrapper"
                                    x-data="{ pwShow: false }"
                                >

                                    <input
                                        :type="pwShow ? 'text' : 'password'"
                                        name="password"
                                        placeholder="••••••••"
                                        class="login-input"
                                        dir="ltr"
                                        autocomplete="current-password"
                                    >

                                    <!-- Lock Icon -->
                                    <span class="login-input-icon">

                                        <svg
                                            width="100%"
                                            height="100%"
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


                                    <!-- Password Visibility -->
                                    <button
                                        type="button"
                                        @click="pwShow = !pwShow"
                                        tabindex="-1"
                                        class="password-toggle"
                                        aria-label="{{ __('إظهار كلمة المرور') }}"
                                    >

                                        <!-- Show -->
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


                                        <!-- Hide -->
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


                                <!-- Forgot Password -->
                                <a
                                    href="{{ route('password.request') }}"
                                    class="forgot-password"
                                >
                                    {{ __('نسيت كلمة المرور؟') }}
                                </a>

                            </div>


                            <!-- Submit -->
                            <button
                                type="submit"
                                class="login-submit"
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


                        <!-- Register -->
                        <p class="register-text">

                            {{ __('ليس لديك حساب؟') }}

                            <a href="{{ route('register') }}">
                                {{ __('إنشاء حساب جديد') }}
                            </a>

                        </p>


                        <!-- QR Login -->
                        <div
                            x-data="qrLogin()"
                            class="qr-login-wrapper"
                        >

                            <button
                                type="button"
                                @click="open()"
                                class="qr-login-btn"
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


                            <!-- QR Modal -->
                            <div
                                x-show="showModal"
                                x-cloak
                                style="display:none"
                                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                                @click.self="close()"
                            >

                                <div class="bg-white dark:bg-navy-900 rounded-3xl p-8 max-w-sm w-full text-center">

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

                    </div>

                </div>

            </main>

        </div>

    </div>


    <!-- =============================================================
         QR LOGIN SCRIPT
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


                        this.pollTimer = setInterval(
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

                            window.location.href = data.redirect;

                        } else if (data.status === 'expired') {

                            clearInterval(this.pollTimer);

                            this.statusText =
                                @json(__('انتهت صلاحية الرمز.'));
                        }

                    } catch (e) {

                        /*
                         * Transient network hiccup.
                         * Keep polling.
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