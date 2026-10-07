<section class="bg-white border rounded-2xl p-5 space-y-4">
    <h2 class="font-bold">{{ __('Activity and outcome dashboard') }}</h2>
    <p>{{ __('Activities describe support provided; outcomes describe measured results. Only the latest measurement per project, metric and unit is counted.') }}</p>
    <p>{{ __('Active supported projects') }}: {{ $impactStats['active'] }}</p>
    <h3 class="font-bold">{{ __('Support activities') }}</h3>
    <div class="grid sm:grid-cols-3 gap-3">@forelse($activityMetrics as $type => $total)<article class="border rounded-xl p-3">{{ __($type) }}: <strong>{{ $total }}</strong></article>@empty<p>{{ __('No recorded activities yet') }}</p>@endforelse</div>
    <h3 class="font-bold">{{ __('Measured outcomes') }}</h3>
    <div class="overflow-x-auto"><table class="w-full"><thead><tr><th>{{ __('Outcome metric') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Before support') }}</th><th>{{ __('After support') }}</th><th>{{ __('Measured change') }}</th></tr></thead><tbody>@forelse($outcomeMetrics as $metric)<tr><td>{{ __($metric->metric) }}</td><td>{{ __($metric->unit) }}</td><td>{{ $metric->baseline }}</td><td>{{ $metric->measured }}</td><td>{{ $metric->change_value }}</td></tr>@empty<tr><td colspan="5">{{ __('No outcome measurements yet') }}</td></tr>@endforelse</tbody></table></div>
</section>
