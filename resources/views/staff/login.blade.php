<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" type="image/png">
    <title>{{ __('تسجيل دخول الموظفين - Orbit') }}</title>
    @vite(['resources/css/app.css'])
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Cairo', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
    @include('layouts.partials._localization')
</head>
<body class="bg-slate-50 flex items-center justify-center min-h-screen p-4">

    <div class="max-w-md w-full">
        <div class="bg-white rounded-[2.5rem] shadow-2xl shadow-navy-100/50 p-6 sm:p-10 border border-slate-50 relative overflow-hidden">

            <div class="flex justify-center mb-4 sm:mb-8">
                <div class="w-14 h-14 sm:w-20 sm:h-20 flex items-center justify-center bg-navy-900 rounded-2xl">
                    <span class="text-white font-black text-3xl italic">O</span>
                </div>
            </div>

            <h1 class="text-2xl sm:text-3xl font-black text-center text-slate-800 mb-2">{{ __('نظام مهام الموظفين') }}</h1>
            <p class="text-center text-slate-400 mb-6 sm:mb-10 font-medium">{{ __('للموظفين المُعيَّنين فقط') }}</p>

            @if($errors->any())
                <div class="bg-rose-50 border border-rose-100 text-rose-600 rounded-2xl p-4 mb-6 text-sm font-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('staff.login.attempt') }}" method="POST" class="space-y-4 sm:space-y-6">
                @csrf
                <div>
                    <label class="block text-slate-700 font-bold mb-2 mr-1">{{ __('البريد الإلكتروني') }}</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="you@orbit.com" class="w-full bg-slate-50 border-2 border-transparent focus:border-navy-300 focus:bg-white rounded-2xl py-4 px-6 outline-none transition-all font-medium text-left" dir="ltr">
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-2 mr-1">{{ __('كلمة المرور') }}</label>
                    <div class="relative" x-data="{ pwShow: false }">
                        <input type="password" :type="pwShow ? 'text' : 'password'" name="password" placeholder="••••••••" class="w-full bg-slate-50 border-2 border-transparent focus:border-navy-300 focus:bg-white rounded-2xl py-4 pl-6 pr-14 outline-none transition-all font-medium text-left" dir="ltr">
                        <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-4 flex items-center text-slate-300 hover:text-navy-600 transition-colors">
                            <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full bg-navy-900 hover:bg-navy-800 text-white py-4 rounded-2xl font-black transition shadow-lg">
                    {{ __('تسجيل الدخول') }}
                </button>
            </form>
            @auth('staff')<a href="{{ route('login') }}" class="block text-center mt-4">{{ __('صفحة الطلاب') }}</a>@endauth
        </div>
    </div>
</body>
</html>
