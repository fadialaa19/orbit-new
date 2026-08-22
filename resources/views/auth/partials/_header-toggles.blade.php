{{-- شريط علوي صغير: تبديل الوضع الليلي + اللغة + رجوع للرئيسية - نفس آلية بقية الموقع، تظهر/تختفي حسب إعدادات الإدارة --}}
<div class="flex justify-between items-center mb-4">
    <div class="flex items-center gap-2" x-data="{ theme: localStorage.getItem('theme') === 'dark' }">
        @if(\App\Models\Setting::get('dark_mode_enabled', true))
        <button type="button"
                @click="theme = !theme; document.documentElement.classList.toggle('dark', theme); localStorage.setItem('theme', theme ? 'dark' : 'light')"
                class="w-9 h-9 rounded-full bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 flex items-center justify-center text-slate-500 dark:text-navy-100 transition">
            <svg x-show="!theme" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
            <svg x-show="theme" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
        </button>
        @endif
        @if(\App\Models\Setting::get('language_switch_enabled', true))
        <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}">
            @csrf
            <button type="submit" class="w-9 h-9 rounded-full bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 flex items-center justify-center text-slate-500 dark:text-navy-100 font-black text-xs transition">
                {{ app()->getLocale() === 'en' ? 'AR' : 'EN' }}
            </button>
        </form>
        @endif
    </div>
    <a href="/" class="flex items-center gap-2 text-slate-500 dark:text-navy-200 hover:text-gold-600 font-bold text-sm transition">
        <span>{{ __('العودة للرئيسية') }}</span>
        <svg class="w-4 h-4 {{ app()->getLocale() === 'en' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
    </a>
</div>
