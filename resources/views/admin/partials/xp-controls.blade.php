<div class="orbit-ui">
<form method="POST" action="{{ route('admin.xp.settings') }}" class="bg-white border rounded-2xl p-6 flex flex-wrap gap-4 items-end">
    @csrf
    <label>{{ __('فترة منح النقاط بالثواني') }}<input name="xp_interval_seconds" type="number" min="60" max="2592000" required value="{{ \App\Models\Setting::get('xp_interval_seconds', 3600) }}" class="block border rounded-xl p-3"></label>
    <label>{{ __('عدد النقاط لكل فترة') }}<input name="xp_interval_reward" type="number" min="0" max="100000" required value="{{ \App\Models\Setting::get('xp_interval_reward', 25) }}" class="block border rounded-xl p-3"></label>
    <button class="bg-gold-600 text-white p-3 rounded-xl">{{ __('حفظ إعدادات النقاط') }}</button>
</form>

</div>
