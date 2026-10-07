@extends('layouts.dashboard')
@section('title', __('تأكيد الطلب'))
@section('content')
<div class="orbit-ui">
<div class="max-w-4xl mx-auto p-6 space-y-6">
    <h1 class="text-2xl font-black">{{ __('راجع الطلب ثم أرسله عبر واتساب') }}</h1>
    <pre class="whitespace-pre-wrap rounded-2xl border p-6 font-sans">{{ $message }}</pre>
    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-block bg-emerald-600 text-white px-6 py-3 rounded-xl">{{ __('إرسال عبر واتساب') }}</a>
    <a href="{{ route('dashboard.document-requests') }}">{{ __('تعديل الطلب') }}</a>
</div>
</div>
@endsection
