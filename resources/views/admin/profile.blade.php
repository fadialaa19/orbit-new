@extends('layouts.admin')

@section('title', __('ملفي الشخصي'))
@section('breadcrumb', __('ملفي الشخصي'))

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm font-bold px-5 py-3 rounded-2xl">{{ __(session('success')) }}</div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-100 text-rose-700 text-sm font-bold px-5 py-3 rounded-2xl space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- بيانات الملف الشخصي --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-lg font-black text-slate-900">{{ __('ملفي الشخصي') }}</h1>
            <span class="text-[10px] font-black px-3 py-1.5 rounded-xl {{ $admin->show_on_team ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">
                {{ $admin->show_on_team ? '✓ ظاهر بصفحة الفريق العامة' : 'غير ظاهر بصفحة الفريق' }}
            </span>
        </div>

        <p class="text-[11px] text-slate-400 font-bold mb-6">{{ __('الاسم والصورة والنبذة وروابط التواصل ممكن تظهر للعامة بصفحة "عن المنصة" إذا فعّلت خيار "إظهار بصفحة الفريق" من صفحة المدراء.') }}</p>

        @if($linkedStaff)
            <div class="bg-navy-50 border border-navy-100 text-navy-700 text-[11px] font-bold px-4 py-3 rounded-xl mb-6 flex items-start gap-2">
                <span>🔗</span>
                <span>{{ __('حسابك هذا مرتبط بحساب موظف بنظام مهام الموظفين. الاسم والصورة والنبذة وروابط التواصل مشتركة بين الحسابين: أي تعديل تحفظه هون بينعكس مباشرة على حسابك كموظف.') }}</span>
            </div>
        @endif

        <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gold-100 text-gold-700 flex items-center justify-center text-xl font-black overflow-hidden shrink-0">
                    @if($admin->avatar)
                        <img src="{{ $admin->avatar }}" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr($admin->name, 0, 1) }}
                    @endif
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('صورتك الشخصية') }}</label>
                    <input type="file" name="avatar" accept="image/*" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-3 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black file:text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الاسم') }}</label>
                    <input type="text" name="name" required value="{{ old('name', $admin->name) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                </div>
                <div>
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('البريد الإلكتروني') }}</label>
                    <input type="email" name="email" required dir="ltr" value="{{ old('email', $admin->email) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('اللقب الوظيفي') }}</label>
                    <input type="text" name="job_title" placeholder="{{ __('مثلاً: مطوّر ومبرمج المنصة') }}" value="{{ old('job_title', $admin->job_title) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('نبذة عنك') }}</label>
                <textarea name="team_bio" rows="3" placeholder="{{ __('عرّف زوار الموقع عنك بشكل مختصر...') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">{{ old('team_bio', $admin->team_bio) }}</textarea>
            </div>

            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">{{ __('روابط التواصل الاجتماعي') }}</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="url" name="instagram_url" dir="ltr" placeholder="{{ __('رابط انستقرام') }}" value="{{ old('instagram_url', $admin->instagram_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="facebook_url" dir="ltr" placeholder="{{ __('رابط فيسبوك') }}" value="{{ old('facebook_url', $admin->facebook_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="telegram_url" dir="ltr" placeholder="{{ __('رابط تيليجرام') }}" value="{{ old('telegram_url', $admin->telegram_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="twitter_url" dir="ltr" placeholder="{{ __('رابط إكس (تويتر)') }}" value="{{ old('twitter_url', $admin->twitter_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="linkedin_url" dir="ltr" placeholder="{{ __('رابط لينكدإن') }}" value="{{ old('linkedin_url', $admin->linkedin_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="whatsapp_url" dir="ltr" placeholder="{{ __('رابط واتساب (https://wa.me/9705xxxxxxx)') }}" value="{{ old('whatsapp_url', $admin->whatsapp_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition sm:col-span-2">
                </div>
            </div>

            <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('حفظ التعديلات') }}</button>
        </form>
    </div>

    {{-- تغيير كلمة المرور --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-6">
        <h2 class="text-lg font-black text-slate-900 mb-6">{{ __('تغيير كلمة المرور') }}</h2>
        <form action="{{ route('admin.profile.password') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('كلمة المرور الحالية') }}</label>
                <div class="relative" x-data="{ pwShow: false }">
                    <input type="password" :type="pwShow ? 'text' : 'password'" name="current_password" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                        <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('كلمة المرور الجديدة') }}</label>
                <div class="relative" x-data="{ pwShow: false }">
                    <input type="password" :type="pwShow ? 'text' : 'password'" name="password" required minlength="8" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                        <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('تأكيد كلمة المرور الجديدة') }}</label>
                <div class="relative" x-data="{ pwShow: false }">
                    <input type="password" :type="pwShow ? 'text' : 'password'" name="password_confirmation" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                        <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 shadow-lg transition-all">{{ __('تغيير كلمة المرور') }}</button>
        </form>
    </div>
</div>
@endsection
