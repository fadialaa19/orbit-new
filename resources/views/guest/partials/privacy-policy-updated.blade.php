@php($policyUpdatedAt = app(\App\Services\PrivacyPolicyContent::class)->policy()?->updated_at)
@if($policyUpdatedAt)
    {{ app()->getLocale() === 'en' ? 'Last updated: ' : 'آخر تحديث: ' }}{{ $policyUpdatedAt->locale(app()->getLocale())->translatedFormat('j F Y') }}
@else
    {{ app()->getLocale() === 'en' ? 'Last updated: September 2026' : 'آخر تحديث: سبتمبر 2026' }}
@endif
