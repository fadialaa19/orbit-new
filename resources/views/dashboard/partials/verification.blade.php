<div class="orbit-ui">
<section class="bg-white dark:bg-navy-800 rounded-2xl border p-6 space-y-3">
    <h2 class="font-black text-xl">{{ __('توثيق الحساب') }} @if($user->account_verified_at)<span class="text-blue-500">✓</span>@endif</h2>
    <p>{{ __('اكتمال الملف المطلوب (%)') }}: {{ \App\Models\Setting::get('verification_min_completion', 100) }}%</p>
    <p>{{ __('ساعات الاستخدام الفعلي المطلوبة') }}: {{ \App\Models\Setting::get('verification_min_seconds', 36000) / 3600 }} · {{ __('وقت استخدامك') }}: {{ round($user->total_time_spent_seconds / 3600, 2) }}</p>
    <p class="whitespace-pre-line">{{ \App\Models\Setting::get('verification_extra_requirements') }}</p>
    @error('verification')<p role="alert" class="text-rose-600">{{ $message }}</p>@enderror
    @if(!$user->account_verified_at)
        <form method="POST" action="{{ route('dashboard.verification.request') }}">@csrf<button class="bg-gold-600 text-white rounded-xl p-3">{{ __('طلب توثيق الحساب') }}</button></form>
    @endif
</section>

</div>
