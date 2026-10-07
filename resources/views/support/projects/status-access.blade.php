@extends('layouts.app')
@section('title', __('Follow your project application'))
@section('content')
<div class="orbit-ui"><div class="max-w-2xl mx-auto px-5 py-12 space-y-6">
    <x-orbit-page-header :title="__('Follow your project application')" :subtitle="__('Use your application reference and the email address used when applying.')" />
    @if(session('success'))<p role="status" class="bg-emerald-50 text-emerald-800 rounded-xl p-4">{{ session('success') }}</p>@endif
    <form action="{{ route('support.projects.status.link') }}" method="POST" class="bg-white border rounded-2xl p-6 space-y-4">@csrf
        <label class="block">{{ __('Application reference') }}<input name="reference" required maxlength="100" value="{{ old('reference') }}" class="block w-full border rounded-xl p-3"></label>
        <label class="block">{{ __('Email') }}<input type="email" name="email" required maxlength="255" value="{{ old('email') }}" class="block w-full border rounded-xl p-3"></label>
        @foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('Send private status link') }}</button>
    </form>
</div></div>
@endsection
