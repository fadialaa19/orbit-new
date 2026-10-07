@extends('layouts.app')
@section('title', __('My contributions'))
@section('content')
<div class="orbit-ui">
<main class="max-w-6xl mx-auto py-12 px-5 space-y-6">
    <h1 class="font-black text-3xl">{{ __('My contributions') }}</h1><a href="{{ route('support.funds.index') }}" class="text-gold-600">{{ __('كل الحملات') }}</a>
    <form action="{{ route('support.funds.report') }}" class="border rounded-xl p-5 flex flex-wrap gap-3"><input name="from" type="date" class="border p-3 rounded-xl"><input name="to" type="date" class="border p-3 rounded-xl"><button name="format" value="csv" class="border p-3 rounded-xl">{{ __('تصدير CSV') }}</button><button name="format" value="xlsx" class="border p-3 rounded-xl">Excel</button></form>
    @include('layouts.partials._flash')
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    <section class="space-y-3"><h2 class="font-bold text-xl">{{ __('التبرعات') }}</h2>@forelse($donations as $donation)<article class="border rounded-2xl p-5"><h3>{{ $donation->reference }} · {{ $donation->campaign->title }}</h3><p>{{ __(str_replace('_',' ',$donation->status)) }} · {{ \App\Services\FundMoney::display($donation->verified_minor ?? $donation->claimed_minor) }} {{ $donation->original_currency }}</p>@include('support.finance.donor-update')</article>@empty<p>{{ __('لا توجد تبرعات') }}</p>@endforelse{{ $donations->links() }}</section>
    <section class="space-y-3"><h2 class="font-bold text-xl">{{ __('الإيصالات') }}</h2>@foreach($receipts as $receipt)<a href="{{ route('support.funds.receipt',$receipt->reference) }}" class="block border rounded-2xl p-5">{{ $receipt->reference }} · {{ $receipt->status === 'valid' ? __('إيصال صالح') : __('إيصال مبطل') }} · {{ __('النسخة') }} {{ $receipt->version }}</a>@endforeach</section>
    <section class="space-y-3"><h2 class="font-bold text-xl">{{ __('Pledges and matching') }}</h2>@foreach($pledges as $pledge)<article class="border rounded-2xl p-5">{{ $pledge->reference }} · {{ \App\Services\FundMoney::display($pledge->amount_minor) }} {{ $pledge->currency }} · {{ __($pledge->status) }}</article>@endforeach @foreach($matching as $program)<article class="border rounded-2xl p-5">#{{ $program->id }} · {{ __('Matching budget') }} {{ \App\Services\FundMoney::display($program->maximum_minor) }} · {{ $program->starts_at }} – {{ $program->ends_at }}</article>@endforeach</section>
    <section class="space-y-3"><h2 class="font-bold text-xl">{{ __('Impact') }}</h2>@foreach($impact as $record)<article class="border rounded-2xl p-5"><strong>{{ $record->reference }}</strong><p>{{ $record->public_summary }}</p></article>@endforeach</section>
</main>
</div>
@endsection
