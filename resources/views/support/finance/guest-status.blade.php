@extends('layouts.app')
@section('title', __('Your contribution status'))
@section('content')
<div class="orbit-ui"><div class="max-w-3xl mx-auto px-5 py-12 space-y-6">
    <x-orbit-page-header :title="__('Your contribution status')" :subtitle="$donation->reference" />
    @include('layouts.partials._flash')
    <section class="bg-white border rounded-2xl p-6 space-y-4">
        <h2 class="font-bold text-xl">{{ $donation->campaign->title }}</h2>
        <p>{{ __(str_replace('_', ' ', $donation->status)) }}</p>
        <p>{{ \App\Services\FundMoney::display($donation->verified_minor ?? $donation->claimed_minor) }} {{ $donation->original_currency }}</p>
        @foreach($errors->all() as $error)<p class="text-red-600">{{ $error }}</p>@endforeach
        @include('support.finance.donor-update')
    </section>
    <section class="bg-white border rounded-2xl p-6 space-y-3"><h2 class="font-bold">{{ __('الإيصالات') }}</h2>
        @forelse($receipts as $receipt)<a class="block text-gold-600" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('support.funds.receipt', now()->addMinutes(30), ['reference' => $receipt->reference]) }}">{{ $receipt->reference }} · {{ $receipt->status === 'valid' ? __('إيصال صالح') : __('إيصال مبطل') }}</a>@empty<p>{{ __('Receipts appear after the contribution is approved.') }}</p>@endforelse
    </section>
</div></div>
@endsection
