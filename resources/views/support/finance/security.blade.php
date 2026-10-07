@extends('layouts.admin')
@section('title', __('أمان الدعم المالي'))
@section('content')
<div class="orbit-ui">
<div class="max-w-3xl mx-auto bg-white rounded-3xl border p-8 space-y-5">
    <h1 class="font-black text-2xl">{{ __('أمان الدعم المالي') }}</h1>
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    @if(auth()->user()->finance_totp_confirmed_at)<p>{{ __('المصادقة الثنائية مفعلة لهذا الحساب.') }}</p>
    @else
        <p>{{ __('أضف المفتاح التالي إلى تطبيق المصادقة، ثم أدخل الرمز لتأكيد التفعيل.') }}</p>
        <code class="block break-all bg-slate-100 rounded-xl p-4" dir="ltr">{{ $secret }}</code>
        <form method="POST" action="{{ route('admin.funds.security.activate') }}" class="space-y-4">@csrf @include('support.finance.confirm')<button class="bg-gold-600 text-white p-3 rounded-xl">{{ __('تفعيل المصادقة الثنائية') }}</button></form>
    @endif
</div>
</div>
@endsection
