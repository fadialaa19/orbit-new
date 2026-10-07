@extends('layouts.app')
@section('title', __('Follow a contribution by email'))
@section('content')
<div class="orbit-ui"><div class="max-w-2xl mx-auto px-5 py-12 space-y-6">
    <x-orbit-page-header :title="__('Follow a contribution by email')" />
    @include('layouts.partials._flash')
    <form method="POST" action="{{ route('support.funds.guest.link') }}" class="bg-white border rounded-2xl p-6 space-y-4">@csrf
        <label class="block">{{ __('رقم التبرع') }}<input name="reference" required maxlength="100" class="block w-full border rounded-xl p-3"></label>
        <label class="block">{{ __('البريد الإلكتروني') }}<input type="email" name="email" required maxlength="255" class="block w-full border rounded-xl p-3"></label>
        @foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('Send private status link') }}</button>
    </form>
</div></div>
@endsection
