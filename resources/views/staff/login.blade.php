<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" type="image/png">
    <title>تسجيل دخول الموظفين - Orbit</title>
    @vite(['resources/css/app.css'])
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Cairo', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 flex items-center justify-center min-h-screen p-4">

    <div class="max-w-md w-full">
        <div class="bg-white rounded-[2.5rem] shadow-2xl shadow-navy-100/50 p-6 sm:p-10 border border-slate-50 relative overflow-hidden">

            <div class="flex justify-center mb-4 sm:mb-8">
                <div class="w-14 h-14 sm:w-20 sm:h-20 flex items-center justify-center bg-navy-900 rounded-2xl">
                    <span class="text-white font-black text-3xl italic">O</span>
                </div>
            </div>

            <h1 class="text-2xl sm:text-3xl font-black text-center text-slate-800 mb-2">نظام مهام الموظفين</h1>
            <p class="text-center text-slate-400 mb-6 sm:mb-10 font-medium">للموظفين المُعيَّنين فقط</p>

            @if($errors->any())
                <div class="bg-rose-50 border border-rose-100 text-rose-600 rounded-2xl p-4 mb-6 text-sm font-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('staff.login.attempt') }}" method="POST" class="space-y-4 sm:space-y-6">
                @csrf
                <div>
                    <label class="block text-slate-700 font-bold mb-2 mr-1">البريد الإلكتروني</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="you@orbit.com" class="w-full bg-slate-50 border-2 border-transparent focus:border-navy-300 focus:bg-white rounded-2xl py-4 px-6 outline-none transition-all font-medium text-left" dir="ltr">
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-2 mr-1">كلمة المرور</label>
                    <input type="password" name="password" placeholder="••••••••" class="w-full bg-slate-50 border-2 border-transparent focus:border-navy-300 focus:bg-white rounded-2xl py-4 px-6 outline-none transition-all font-medium text-left" dir="ltr">
                </div>

                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded text-navy-800">
                    <span class="text-slate-500 text-sm font-bold">تذكرني</span>
                </label>

                <button type="submit" class="w-full bg-navy-900 hover:bg-navy-800 text-white py-4 rounded-2xl font-black transition shadow-lg">
                    تسجيل الدخول
                </button>
            </form>
        </div>
    </div>
</body>
</html>
