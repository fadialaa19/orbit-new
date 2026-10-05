<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" type="image/png">

    <title>{{ __('تفعيل الحساب') }} - Orbit</title>

    <script>
        @if(\App\Models\Setting::get('dark_mode_enabled', true))
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
        @endif
    </script>

    @vite(['resources/css/app.css'])

    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @include('layouts.partials._brand-styles')

    <style>

        *, *::before, *::after { box-sizing: border-box; }

        html, body { width: 100%; height: 100%; margin: 0; padding: 0; }

        body {
            font-family: 'Cairo', sans-serif;
            background: #f7f8fa;
            overflow: hidden;
        }

        [x-cloak] { display: none !important; }

        .orbit-page {
            position: relative;
            width: 100vw;
            height: 100dvh;
            min-height: 100dvh;
            padding: 36px 5.4vw;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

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
        .orbit-back-home:hover { color: #ff7200; }
        .dark .orbit-back-home { color: #9ca8ba; }

        .orbit-card {
            position: relative;
            width: 100%;
            max-width: 1255px;
            height: min(900px, calc(100dvh - 72px));
            min-height: 570px;
            display: grid;
            grid-template-columns: minmax(390px, 0.88fr) minmax(500px, 1.12fr);
            column-gap: 32px;
            padding: 27px 44px 27px 40px;
            background: #ffffff;
            border: 1px solid #e4e7eb;
            border-radius: 34px;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.055);
            overflow: hidden;
        }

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

        .orbit-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 14px;
            border-radius: 20px;
            background: linear-gradient(135deg, #ff7600 0%, #ff6700 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 12px 26px rgba(255, 105, 0, .25);
        }
        .orbit-icon svg { width: 28px; height: 28px; color: #fff; }

        .orbit-title { margin: 0; color: #172033; font-size: 24px; line-height: 1.4; font-weight: 900; text-align: center; }

        .orbit-subtitle { margin: 8px 0 4px; color: #929aa8; font-size: 13px; line-height: 1.7; font-weight: 600; text-align: center; }

        .orbit-email {
            display: block;
            direction: ltr;
            text-align: center;
            color: #172033;
            font-weight: 900;
            font-size: 14px;
            margin-bottom: 22px;
        }
        .dark .orbit-email { color: #fff; }

        .orbit-field { width: 100%; margin-bottom: 8px; }

        .orbit-label { display: block; margin-bottom: 6px; color: #263246; font-size: 12px; font-weight: 800; text-align: center; }

        .orbit-code-input {
            width: 100%;
            height: 66px;
            display: block;
            border: 1.5px solid #dfe3e8;
            border-radius: 16px;
            outline: none;
            background: #ffffff;
            color: #172033;
            font-family: 'Courier New', monospace;
            font-size: 30px;
            font-weight: 900;
            text-align: center;
            letter-spacing: 12px;
            direction: ltr;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .orbit-code-input:focus { border-color: #ff7200; box-shadow: 0 0 0 4px rgba(255, 114, 0, .08); }
        .orbit-code-input.orbit-input-error { border-color: #ef4444; }
        .dark .orbit-code-input { background: #172033; border-color: #29364a; color: #fff; }

        .orbit-error-text { margin-top: 6px; color: #ef4444; font-size: 11.5px; font-weight: 700; text-align: center; }
        .orbit-success-text { margin-top: 6px; color: #16a34a; font-size: 11.5px; font-weight: 700; text-align: center; }

        .orbit-submit {
            width: 100%;
            height: 53px;
            margin-top: 14px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #ff7600 0%, #ff6700 100%);
            color: #ffffff;
            font-family: 'Cairo', sans-serif;
            font-size: 14px;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 7px 16px rgba(255, 105, 0, .18);
            transition: transform .2s ease, box-shadow .2s ease, opacity .2s ease;
        }
        .orbit-submit:hover { transform: translateY(-1px); box-shadow: 0 10px 20px rgba(255, 105, 0, .25); }
        .orbit-submit:disabled { opacity: .55; cursor: not-allowed; transform: none; }

        .orbit-resend {
            margin: 18px 0 0;
            text-align: center;
            color: #737d8c;
            font-size: 12px;
            font-weight: 700;
        }
        .orbit-resend button {
            border: 0;
            background: transparent;
            color: #f47716;
            font-weight: 900;
            font-family: 'Cairo', sans-serif;
            font-size: 12px;
            cursor: pointer;
            padding: 0;
        }
        .orbit-resend button:hover { text-decoration: underline; }
        .orbit-resend button:disabled { color: #a1a9b5; cursor: not-allowed; text-decoration: none; }

        .orbit-register { margin: 16px 0 0; text-align: center; color: #737d8c; font-size: 10.5px; font-weight: 700; }
        .orbit-register a { color: #f47716; font-weight: 900; text-decoration: none; }
        .orbit-register a:hover { text-decoration: underline; }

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
        .orbit-branding-side > * { max-width: 100%; }

        .dark body { background: #080d17; }
        .dark .orbit-card { background: #101827; border-color: #1e293b; box-shadow: none; }
        .dark .orbit-title { color: #ffffff; }
        .dark .orbit-subtitle { color: #a5b0c0; }
        .dark .orbit-label { color: #e5e7eb; }
        .dark .orbit-register { color: #9ca8ba; }

        @media (max-width: 1023px) {
            body { overflow: auto; }
            .orbit-page { width: 100%; height: auto; min-height: 100dvh; padding: 32px 15px; overflow: visible; }
            .orbit-card { width: 100%; height: auto; min-height: 0; max-height: none; display: flex; flex-direction: column; gap: 30px; padding: 30px 24px; overflow: visible; }
            .orbit-form-side { order: 1; height: auto; overflow-y: visible; }
            .orbit-branding-side { order: 2; height: auto; min-height: 350px; justify-content: center; }
            .orbit-form { max-width: 420px; }
        }

        @media (max-width: 640px) {
            .orbit-page { padding: 24px 10px; }
            .orbit-card { padding: 24px 17px; border-radius: 23px; gap: 25px; }
            .orbit-title { font-size: 20px; }
            .orbit-code-input { height: 58px; font-size: 24px; letter-spacing: 8px; }
            .orbit-submit { height: 52px; font-size: 13px; }
            .orbit-branding-side { min-height: 270px; }
        }

    </style>

    @include('layouts.partials._localization')
</head>


<body>
<div style="position:fixed;top:16px;inset-inline-end:24px;z-index:80">
    @include('layouts.partials._language-toggle')
</div>


<div class="orbit-page">

    <main class="orbit-card">

        <a href="{{ url('/') }}" class="orbit-back-home">
            <span>{{ __('العودة للرئيسية') }}</span>
            <svg width="16" height="16" class="{{ app()->getLocale() === 'en' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>

        <section class="orbit-form-side">

            <div class="orbit-form"
                 x-data="{
                    code: '',
                    submitting: false,
                    resending: false,
                    cooldown: 0,
                    timer: null,

                    init() {
                        this.startCooldown();
                    },

                    startCooldown() {
                        this.cooldown = 60;
                        clearInterval(this.timer);
                        this.timer = setInterval(() => {
                            if (this.cooldown > 0) this.cooldown--;
                            else clearInterval(this.timer);
                        }, 1000);
                    },

                    onlyDigits() {
                        this.code = this.code.replace(/\D/g, '').slice(0, 6);
                    }
                 }">

                <div class="orbit-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>

                <h1 class="orbit-title">{{ __('تفعيل حسابك') }}</h1>
                <p class="orbit-subtitle">{{ __('أدخل رمز التفعيل المكوّن من 6 أرقام المرسل إلى') }}</p>
                <span class="orbit-email">{{ $email }}</span>

                @if(session('success'))
                    <p class="orbit-success-text" style="margin-bottom: 14px;">{{ __(session('success')) }}</p>
                @endif

                <form action="{{ route('verification.code.verify') }}" method="POST" @submit="submitting = true">
                    @csrf

                    <div class="orbit-field">
                        <label class="orbit-label">{{ __('رمز التفعيل') }}</label>
                        <input type="text" name="code" x-model="code" @input="onlyDigits()"
                               inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code"
                               placeholder="000000" autofocus
                               class="orbit-code-input {{ $errors->has('code') ? 'orbit-input-error' : '' }}">
                        @error('code')<p class="orbit-error-text">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="orbit-submit" :disabled="submitting || code.length !== 6">
                        <span x-show="!submitting">{{ __('تأكيد') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('جارٍ التأكيد...') }}</span>
                    </button>
                </form>

                <form action="{{ route('verification.code.resend') }}" method="POST"
                      @submit="resending = true; startCooldown()">
                    @csrf
                    <p class="orbit-resend">
                        {{ __('لم يصلك الرمز؟') }}
                        <button type="submit" :disabled="cooldown > 0 || resending">
                            <span x-show="cooldown === 0 && !resending">{{ __('إعادة الإرسال') }}</span>
                            <span x-show="resending" x-cloak>{{ __('جارٍ الإرسال...') }}</span>
                            <span x-show="cooldown > 0 && !resending" x-cloak>{{ __('إعادة الإرسال بعد') }} (<span x-text="cooldown"></span>)</span>
                        </button>
                    </p>
                </form>

                <p class="orbit-register">
                    {{ __('استخدمت إيميل خاطئ؟') }}
                    <a href="{{ route('register') }}">{{ __('سجّل من جديد') }}</a>
                </p>

            </div>

        </section>

        <section class="orbit-branding-side">
            @include('auth.partials._branding-panel')
        </section>

    </main>

</div>


</body>
</html>
