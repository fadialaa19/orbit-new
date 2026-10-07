@if($campaign->milestones->isNotEmpty())
<section class="space-y-3"><h2 class="text-xl font-bold">{{ __('Campaign milestones') }}</h2><div class="grid sm:grid-cols-2 gap-3">
@foreach($campaign->milestones as $milestone)<article class="border rounded-xl p-4 space-y-2"><h3 class="font-bold">{{ $milestone->title }}</h3><p>{{ $milestone->description }}</p><p dir="ltr">{{ \App\Services\FundMoney::display($milestone->amount_minor) }} {{ $campaign->currency }}</p>@if($milestone->beneficiary_target)<p>{{ __('Beneficiary target') }}: {{ $milestone->beneficiary_target }}</p>@endif<p>{{ $totals['raised'] >= $milestone->amount_minor ? __('Funding milestone reached') : __('Funding in progress') }}</p></article>@endforeach
</div></section>
@endif
