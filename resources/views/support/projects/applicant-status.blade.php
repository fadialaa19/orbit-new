@extends('layouts.app')
@section('title', __('Your project application status'))
@section('content')
<div class="orbit-ui"><div class="max-w-3xl mx-auto px-5 py-12 space-y-6">
    <x-orbit-page-header :title="__('Your project application status')" :subtitle="$record->reference" />
    @if(session('success'))<p role="status" class="bg-emerald-50 text-emerald-800 rounded-xl p-4">{{ session('success') }}</p>@endif
    <section class="bg-white border rounded-2xl p-6 space-y-3">
        <h2 class="text-2xl font-bold">{{ $record->project_name }}</h2>
        <p>{{ __('Status') }}: {{ __($publicStatus) }}</p>
        <p>{{ __('Last updated') }}: <bdi>{{ $record->updated_at->format('Y-m-d H:i') }}</bdi></p>
        <p>{{ __('Submitting an application does not guarantee acceptance, support, or funding.') }}</p>
    </section>
    @if($record->status === 'needs_information')
        <form method="POST" action="{{ $replyUrl }}" class="bg-white border rounded-2xl p-6 space-y-4">@csrf
            <label class="block">{{ __('Additional information for the review team') }}<textarea name="body" required maxlength="5000" rows="6" class="block w-full border rounded-xl p-3">{{ old('body') }}</textarea></label>
            @foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
            <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('Send information') }}</button>
        </form>
    @endif
    @if($messages->isNotEmpty())<section class="bg-white border rounded-2xl p-6 space-y-4"><h2 class="font-bold">{{ __('Your messages to the review team') }}</h2>@foreach($messages as $message)<article class="border-b py-3"><p class="whitespace-pre-line">{{ $message->body }}</p><time><bdi>{{ $message->created_at }}</bdi></time></article>@endforeach</section>@endif
</div></div>
@endsection
