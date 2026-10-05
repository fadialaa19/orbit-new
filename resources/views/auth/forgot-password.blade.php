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

    <title>{{ __('استعادة كلمة المرور') }} - Orbit</title>


    <!-- Theme -->
    <script>

        @if(\App\Models\Setting::get('dark_mode_enabled', true))

        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }

        @endif

    </script>


    @vite(['resources/css/app.css'])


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

            align-items: center;
            justify-content: center;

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
                24px;

            color: #929aa8;

            font-size: 12px;

            line-height: 1.65;

            font-weight: 600;

            text-align: center;
        }


        /* =========================================================
           ALERT
        ========================================================= */

        .orbit-alert-success {

            margin-bottom: 16px;

            padding: 13px 16px;

            border-radius: 12px;

            background: #ecfdf5;

            border: 1px solid #a7f3d0;

            color: #047857;

            font-size: 12px;

            font-weight: 800;

            text-align: center;
        }

        .dark .orbit-alert-success {

            background: rgba(16, 185, 129, .1);

            border-color: rgba(16, 185, 129, .3);

            color: #6ee7b7;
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

        .orbit-error-text {

            margin-top: 4px;

            color: #ef4444;

            font-size: 11px;

            font-weight: 700;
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
           BUTTONS
        ========================================================= */

        .orbit-submit {

            width: 100%;

            height: 53px;

            margin-top: 5px;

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


        /* =========================================================
           REGISTER / LOGIN LINK
        ========================================================= */

        .orbit-register {

            margin:
                18px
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


        .dark .orbit-title {

            color: #ffffff;
        }


        .dark .orbit-subtitle {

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


            .orbit-submit {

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


            .orbit-submit {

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
             FORGOT PASSWORD
             RTL → RIGHT
        ====================================================== -->

        <section class="orbit-form-side">

            <div class="orbit-form">

                <h1 class="orbit-title">{{ __('نسيت كلمة المرور؟') }}</h1>
                <p class="orbit-subtitle">{{ __('أدخل بريدك الإلكتروني وسنرسل لك رابط استعادة كلمة المرور') }}</p>

                @if(session('success'))
                    <div class="orbit-alert-success">
                        {{ __(session('success')) }}
                    </div>
                @endif

                <form action="{{ route('password.email') }}" method="POST">
                    @csrf

                    <div class="orbit-field">
                        <label class="orbit-label">{{ __('البريد الإلكتروني') }}</label>
                        <div class="orbit-input-wrap">
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="your.email@example.com"
                                   class="orbit-input" dir="ltr" autocomplete="email">
                            <span class="orbit-input-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </span>
                        </div>
                        @error('email')
                            <p class="orbit-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="orbit-submit">
                        <span>{{ __('إرسال رابط الاستعادة') }}</span>
                    </button>
                </form>

                <p class="orbit-register">
                    {{ __('تذكرت كلمة المرور؟') }}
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
