@extends('layouts.admin')
@section('title', __('توثيق حسابات الطلاب'))
@section('breadcrumb', __('توثيق حسابات الطلاب'))
@section('content')
<div class="orbit-ui">
<div class="space-y-6">
    <x-orbit-page-header :title="__('توثيق حسابات الطلاب')" />
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('admin.verifications.settings') }}" class="bg-white p-6 rounded-2xl border grid sm:grid-cols-2 gap-4">
        @csrf
        <label>{{ __('اكتمال الملف المطلوب (%)') }}<input class="block border rounded-xl p-3" name="verification_min_completion" type="number" min="0" max="100" value="{{ \App\Models\Setting::get('verification_min_completion', 100) }}" required></label>
        <label>{{ __('وقت الاستخدام الفعلي المطلوب بالثواني') }}<input class="block border rounded-xl p-3" name="verification_min_seconds" type="number" min="0" max="31536000" value="{{ \App\Models\Setting::get('verification_min_seconds', 36000) }}" required></label>
        <label class="sm:col-span-2">{{ __('شروط إضافية تراجعها الإدارة يدوياً') }}<textarea class="block w-full border rounded-xl p-3" name="verification_extra_requirements">{{ \App\Models\Setting::get('verification_extra_requirements') }}</textarea></label>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
    </form>
    @forelse($requests as $record)
        <article class="bg-white border rounded-2xl p-6 space-y-3">
            <a class="font-black text-lg text-gold-600" href="{{ route('admin.students.show', $record->user_id) }}">{{ $record->student->name }} #{{ $record->user_id }} @if($record->student->account_verified_at)<span class="text-blue-500" aria-label="{{ __('حساب موثق') }}">✓</span>@endif</a>
            <p>{{ $record->status }} · {{ $record->student->calculateProfileCompletion() }}% · {{ round($record->student->total_time_spent_seconds / 3600, 2) }} {{ __('ساعة استخدام فعلي') }}</p>
            <form method="POST" action="{{ route('admin.verifications.review', $record->user_id) }}" class="flex flex-wrap gap-3">@csrf
                <select class="border rounded-xl p-3" name="status"><option value="approved">{{ __('توثيق') }}</option><option value="rejected">{{ __('رفض') }}</option><option value="revoked">{{ __('سحب التوثيق') }}</option></select>
                <input class="border rounded-xl p-3" name="review_note" placeholder="{{ __('ملاحظة المراجعة') }}" value="{{ $record->review_note }}">
                <label><input name="phone_confirmed" type="checkbox" value="1"> {{ __('Phone verified manually') }} · {{ $record->student->phone }}</label>
                <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
            </form>
        </article>
    @empty
        <p class="orbit-empty">{{ __('لا توجد طلبات') }}</p>
    @endforelse
    {{ $requests->links() }}
</div>
</div>
@endsection
