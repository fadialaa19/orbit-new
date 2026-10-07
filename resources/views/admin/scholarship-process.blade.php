@extends('layouts.admin')
@section('title', __('إدارة آلية التقديم'))
@section('breadcrumb', __('إدارة آلية التقديم'))
@section('content')
<div class="orbit-ui">
<div class="space-y-6">
    <x-orbit-page-header :title="__('إدارة آلية التقديم')" :subtitle="$scholarship->title_ar" />
    @if($errors->any())<p class="text-rose-600">{{ $errors->first() }}</p>@endif
    <form action="{{ route('admin.scholarships.process.update', $scholarship) }}" method="POST" class="bg-white rounded-2xl border p-6 space-y-4">
        @csrf @method('PUT')
        <label><input name="process_enabled" type="checkbox" @checked($scholarship->process_enabled)> {{ __('إظهار خدمة آلية التقديم') }}</label>
        <label class="block">{{ __('سعر التفعيل بالشيكل') }}<input name="process_price" type="number" min="0" step="0.01" value="{{ $scholarship->process_price }}" required class="border rounded-xl p-3"></label>
        <label class="block">{{ __('رسالة الخدمة المدفوعة') }}<textarea name="process_locked_message" class="block w-full border rounded-xl p-3">{{ $scholarship->process_locked_message }}</textarea></label>
        <label class="block">{{ __('محتوى آلية التقديم') }}<textarea name="application_process" rows="10" class="block w-full border rounded-xl p-3">{{ $scholarship->getRawOriginal('application_process') }}</textarea></label>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
    </form>
    @forelse($requests as $access)
        <form action="{{ route('admin.scholarships.process.grant', [$scholarship, $access->user_id]) }}" method="POST" class="bg-white rounded-2xl border p-6 flex flex-wrap gap-4 items-center">
            @csrf <span>{{ $access->name }} #{{ $access->user_id }} · {{ $access->status }}</span>
            <select name="status" class="border rounded-xl p-3"><option value="granted">{{ __('منح الوصول') }}</option><option value="revoked">{{ __('سحب الوصول') }}</option></select>
            <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
        </form>
    @empty
        <p class="orbit-empty">{{ __('لا توجد طلبات') }}</p>
    @endforelse
</div>
</div>
@endsection
