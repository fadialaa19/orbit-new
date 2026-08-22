```html
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">

<head>

    <!-- Google tag -->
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

    <script>
        @if(\App\Models\Setting::get('dark_mode_enabled', true))

        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }

        @endif
    </script>

    @vite(['resources/css/app.css'])

    <script
        defer
        src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js">
    </script>

    <script
        defer
        src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js">
    </script>

    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    @include('layouts.partials._brand-styles')


    <style>

        /* =========================================================
           RESET
        ========================================================= */

        * {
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
           التصميم المرجعي 1400 × 1024
        ========================================================= */

        .orbit-login-page {

            width: 100vw;
            height: 100dvh;

            min-height: 100dvh;

            display: flex;

            align-items: center;
            justify-content: center;

            padding: 5vh 5.4vw;

            overflow: hidden;
        }


        /* =========================================================
           MAIN CARD

           في الصورة:
           تقريبًا:
           X = 76px
           Y = 51px
           W = 1254px
           H = 955px
        ========================================================= */

        .orbit-login-card {

            position: relative;

            width: 100%;
            height: 100%;

            max-width: 1255px;
            max-height: 955px;

            min-width: 0;
            min-height: 0;

            background: #ffffff;

            border: 1px solid #e5e7eb;

            border-radius: 34px;

            box-shadow:
                0 5px 18px rgba(15, 23, 42, 0.035);

            overflow: hidden;

            display: grid;

            /*
             * مهم جدًا:
             * بسبب RTL:
             *
             * العنصر الأول = اليمين
             * العنصر الثاني = اليسار
             *
             * لذلك الـ form يأتي أولًا في HTML
             * والـ branding ثانيًا.
             */
            grid-template-columns:
                minmax(390px, 0.88fr)
                minmax(520px, 1.12fr);

            column-gap: 25px;

            padding:
                28px
                52px
                32px
                40px;
        }


        /* =========================================================
           LOGIN SIDE
           RIGHT SIDE
        ========================================================= */

        .orbit-login-form-side {

            width: 100%;
            height: 100%;

            min-width: 0;
            min-height: 0;

            display: flex;

            align-items: center;
            justify-content: center;
        }


        .orbit-login-form {

            width: 100%;

            max-width: 420px;

            margin: 0 auto;

            display: flex;

            flex-direction: column;

            justify-content: center;
        }


        /* =========================================================
           TITLE
        ========================================================= */

        .orbit-login-title {

            margin: 0;

            color: #172033;

            font-size: 29px;

            line-height: 1.45;

            font-weight: 900;

            text-align: right;
        }


        .orbit-login-subtitle {

            margin:

                3px
                0
                26px;

            color: #929aaa;

            font-size: 14px;

            line-height: 1.7;

            font-weight: 600;

            text-align: right;
        }


        /* =========================================================
           GOOGLE
        ========================================================= */

        .orbit-google {

            width: 100%;

            height: 64px;

            display: flex;

            align-items: center;
            justify-content: center;

            gap: 12px;

            border: 1px solid #e0e3e8;

            border-radius: 15px;

            background: #ffffff;

            color: #202b3d;

            font-family: 'Cairo', sans-serif;

            font-size: 14px;

            font-weight: 800;

            text-decoration: none;

            box-shadow:
                0 3px 6px rgba(15, 23, 42, 0.045);

            transition: all .2s ease;
        }


        .orbit-google:hover {

            background: #fcfcfc;

            border-color: #d5d9df;

            transform: translateY(-1px);

            box-shadow:
                0 6px 14px rgba(15, 23, 42, 0.07);
        }


        .orbit-google img {

            width: 23px;
            height: 23px;

            flex-shrink: 0;
        }


        /* =========================================================
           OR
        ========================================================= */

        .orbit-or {

            width: 100%;

            display: flex;

            align-items: center;

            gap: 16px;

            margin:
                24px
                0
                23px;
        }


        .orbit-or-line {

            flex: 1;

            height: 1px;

            background: #e1e4e8;
        }


        .orbit-or-text {

            color: #6e7785;

            font-size: 13px;

            font-weight: 700;
        }


        /* =========================================================
           FIELDS
        ========================================================= */

        .orbit-field {

            width: 100%;

            margin-bottom: 16px;
        }


        .orbit-label {

            display: block;

            margin-bottom: 7px;

            color: #1e293b;

            font-size: 13px;

            font-weight: 800;

            text-align: right;
        }


        .orbit-input-wrap {

            position: relative;

            width: 100%;
        }


        .orbit-input {

            width: 100%;

            height: 59px;

            display: block;

            padding:

                0
                48px;

            border:

                1px solid
                #dfe3e8;

            border-radius: 14px;

            outline: none;

            background: #ffffff;

            color: #172033;

            font-family: 'Cairo', sans-serif;

            font-size: 13px;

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

            color: #9da5b1;

            font-weight: 500;
        }


        .orbit-input-icon {

            position: absolute;

            left: 17px;

            top: 50%;

            width: 20px;
            height: 20px;

            transform:
                translateY(-50%);

            color: #aab2be;

            pointer-events: none;
        }


        .orbit-password-toggle {

            position: absolute;

            right: 16px;

            top: 50%;

            width: 21px;
            height: 21px;

            padding: 0;

            border: 0;

            background: transparent;

            color: #9ca5b2;

            transform:
                translateY(-50%);

            display: flex;

            align-items: center;
            justify-content: center;

            cursor: pointer;
        }


        .orbit-password-toggle:hover {

            color: #ff7200;
        }


        .orbit-password-toggle svg {

            width: 19px;
            height: 19px;
        }


        /* =========================================================
           FORGOT
        ========================================================= */

        .orbit-forgot {

            display: inline-block;

            margin-top: 5px;

            color: #f47716;

            font-size: 12px;

            font-weight: 800;

            text-decoration: none;
        }


        .orbit-forgot:hover {

            text-decoration: underline;
        }


        /* =========================================================
           LOGIN BUTTON
        ========================================================= */

        .orbit-submit {

            width: 100%;

            height: 65px;

            margin-top: 2px;

            border: 0;

            border-radius: 14px;

            background:
                linear-gradient(
                    135deg,
                    #ff7600 0%,
                    #ff6700 100%
                );

            color: white;

            font-family: 'Cairo', sans-serif;

            font-size: 16px;

            font-weight: 900;

            display: flex;

            align-items: center;
            justify-content: center;

            gap: 11px;

            cursor: pointer;

            box-shadow:
                0 8px 18px
                rgba(255, 105, 0, .18);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .orbit-submit:hover {

            transform: translateY(-1px);

            box-shadow:
                0 11px 24px
                rgba(255, 105, 0, .25);
        }


        .orbit-submit:active {

            transform: translateY(1px);
        }


        .orbit-submit svg {

            width: 20px;
            height: 20px;
        }


        /* =========================================================
           REGISTER
        ========================================================= */

        .orbit-register {

            margin:

                18px
                0
                0;

            text-align: center;

            color: #737d8d;

            font-size: 13px;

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

        .orbit-qr-wrapper {

            width: 100%;

            margin-top: 21px;
        }


        .orbit-qr-button {

            width: 100%;

            height: 64px;

            border:

                1px solid
                #dfe3e8;

            border-radius: 14px;

            background: #ffffff;

            color: #303b4d;

            font-family: 'Cairo', sans-serif;

            font-size: 13px;

            font-weight: 800;

            display: flex;

            align-items: center;
            justify-content: center;

            gap: 9px;

            cursor: pointer;

            transition: all .2s ease;
        }


        .orbit-qr-button:hover {

            border-color: #ffbf8b;

            color: #f47716;

            background: #fffaf6;
        }


        .orbit-qr-button svg {

            width: 19px;
            height: 19px;
        }


        /* =========================================================
           BRANDING SIDE
           LEFT SIDE
        ========================================================= */

        .orbit-branding-side {

            width: 100%;
            height: 100%;

            min-width: 0;
            min-height: 0;

            display: flex;

            align-items: center;
            justify-content: center;
        }


        /* =========================================================
           DARK MODE
        ========================================================= */

        .dark body {

            background: #080d17;
        }


        .dark .orbit-login-card {

            background: #101827;

            border-color: #1e293b;

            box-shadow: none;
        }


        .dark .orbit-login-title {

            color: #ffffff;
        }


        .dark .orbit-login-subtitle {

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


        .dark .orbit-or-line {

            background: #29364a;
        }


        .dark .orbit-or-text,
        .dark .orbit-register {

            color: #9ca8ba;
        }


        /* =========================================================
           RESPONSIVE
        ========================================================= */

        /*
         * 1400 × 1024
         * التصميم الأساسي للصورة المرجعية
         */

        @media (min-width: 1200px) {

            .orbit-login-page {

                padding:
                    5vh
                    5.4vw;
            }

            .orbit-login-card {

                max-width: 1255px;
                max-height: 955px;
            }
        }


        /*
         * شاشات اللابتوب
         */

        @media (min-width: 1024px)
        and (max-width: 1199px) {

            .orbit-login-page {

                padding:
                    28px;
            }

            .orbit-login-card {

                padding:
                    25px
                    35px;

                column-gap: 15px;

                grid-template-columns:
                    minmax(350px, .9fr)
                    minmax(440px, 1.1fr);
            }

            .orbit-login-form {

                max-width: 390px;
            }

            .orbit-login-title {

                font-size: 25px;
            }

            .orbit-google {

                height: 56px;
            }

            .orbit-input {

                height: 53px;
            }

            .orbit-submit {

                height: 57px;
            }

            .orbit-qr-button {

                height: 54px;
            }
        }


        /*
         * Tablet
         */

        @media (max-width: 1023px) {

            body {

                overflow: auto;
            }


            .orbit-login-page {

                height: auto;
                min-height: 100dvh;

                padding: 16px;

                overflow: visible;
            }


            .orbit-login-card {

                height: auto;

                max-height: none;

                display: flex;

                flex-direction: column;

                gap: 35px;

                padding: 30px 25px;

                overflow: visible;
            }


            /*
             * RTL:
             * الفورم أولًا = الأعلى
             * الصورة ثانيًا = الأسفل
             */

            .orbit-login-form-side {

                order: 1;

                height: auto;
            }


            .orbit-branding-side {

                order: 2;

                height: auto;

                min-height: 400px;
            }


            .orbit-login-form {

                max-width: 520px;
            }
        }


        /*
         * Mobile
         */

        @media (max-width: 640px) {

            .orbit-login-page {

                padding: 10px;
            }


            .orbit-login-card {

                padding: 25px 18px;

                border-radius: 24px;

                gap: 25px;
            }


            .orbit-login-title {

                font-size: 22px;
            }


            .orbit-login-subtitle {

                margin-bottom: 20px;

                font-size: 12px;
            }


            .orbit-google {

                height: 52px;

                font-size: 12px;
            }


            .orbit-input {

                height: 52px;
            }


            .orbit-submit {

                height: 54px;

                font-size: 14px;
            }


            .orbit-qr-button {

                height: 51px;

                font-size: 12px;
            }


            .orbit-branding-side {

                min-height: 280px;
            }
        }


        /*
         * Small mobile
         */

        @media (max-width: 380px) {

            .orbit-login-card {

                padding:
                    20px
                    14px;
            }


            .orbit-login-title {

                font-size: 20px;
            }


            .orbit-login-subtitle {

                font-size: 11px;
            }
        }

    </style>

</head>


<body>

<div class="orbit-login-page">

    <div class="orbit-login-card">


        <!-- =====================================================
             IMPORTANT:
             FORM FIRST
             BRANDING SECOND

             لأن الصفحة RTL
             وهذا يجعل:
             FORM  → RIGHT
             BRANDING → LEFT
        ====================================================== -->


        <!-- =====================================================
             LOGIN — RIGHT
        ====================================================== -->

        <div class="orbit-login-form-side">

            <div class="orbit-login-form">


                <h1 class="orbit-login-title">
                    {{ __('مرحباً بعودتك!') }}
                </h1>


                <p class="orbit-login-subtitle">
                    {{ __('سجِّل دخولك وأرسل رحلتك نحو فرصتك القادمة') }}
                </p>


                <!-- Google -->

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


                <!-- OR -->

                <div class="orbit-or">

                    <div class="orbit-or-line"></div>

                    <span class="orbit-or-text">
                        {{ __('أو') }}
                    </span>

                    <div class="orbit-or-line"></div>

                </div>


                <!-- FORM -->

                <form
                    action="{{ route('login') }}"
                    method="POST"
                >

                    @csrf


                    <!-- Email -->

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


                    <!-- Password -->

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


                            <!-- Lock -->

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


                            <!-- Eye -->

                            <button
                                type="button"
                                @click="pwShow = !pwShow"
                                tabindex="-1"
                                class="orbit-password-toggle"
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


                    <!-- Submit -->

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


                <!-- Register -->

                <p class="orbit-register">

                    {{ __('ليس لديك حساب؟') }}

                    <a href="{{ route('register') }}">
                        {{ __('إنشاء حساب جديد') }}
                    </a>

                </p>


                <!-- QR -->

                <div
                    x-data="qrLogin()"
                    class="orbit-qr-wrapper"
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


        <!-- =====================================================
             BRANDING — LEFT
        ====================================================== -->

        <div class="orbit-branding-side">

            @include('auth.partials._branding-panel')

        </div>


    </div>

</div>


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


                    } else if (data.status === 'expired') {

                        clearInterval(this.pollTimer);

                        this.statusText =
                            @json(__('انتهت صلاحية الرمز.'));
                    }


                } catch (e) {

                    // Keep polling on temporary network errors.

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
```
