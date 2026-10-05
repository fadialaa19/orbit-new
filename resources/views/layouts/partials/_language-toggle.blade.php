@if(\App\Models\Setting::get('language_switch_enabled', true))
    <form method="POST" action="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}">
        @csrf
        <button type="submit" class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-bold text-slate-700" aria-label="{{ app()->getLocale() === 'en' ? 'Switch to Arabic' : 'التبديل إلى الإنجليزية' }}">
            {{ app()->getLocale() === 'en' ? 'AR' : 'EN' }}
        </button>
    </form>
@endif