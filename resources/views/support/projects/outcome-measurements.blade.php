<section class="space-y-4">
    <h3 class="font-bold">{{ __('Measured outcomes') }}</h3>
    <p>{{ __('Record measured results separately from support activities. Funding totals remain separated by currency.') }}</p>
    @foreach($measurements as $measurement)
        <article class="border rounded-xl p-4"><strong>{{ __($measurement->metric) }}</strong><p>{{ $measurement->before_value }} → {{ $measurement->after_value }} {{ __($measurement->unit) }} · {{ $measurement->measured_at }}</p><p>{{ $measurement->evidence_notes }}</p></article>
    @endforeach
    <form action="{{ route('admin.projects.outcomes.store', $application) }}" method="POST" class="grid sm:grid-cols-2 gap-3">
        @csrf
        <label>{{ __('Outcome metric') }}<select name="metric" required>@foreach(\App\Http\Controllers\Admin\AdminProjectSupportController::OUTCOME_METRICS as $metric)<option value="{{ $metric }}">{{ __($metric) }}</option>@endforeach</select></label>
        <label>{{ __('Unit or funding currency') }}<input name="unit" value="count" required maxlength="30" list="outcome-units"><datalist id="outcome-units"><option value="count">@foreach(\App\Services\FundMoney::CURRENCIES as $currency)<option value="{{ $currency }}">@endforeach</datalist></label>
        <label>{{ __('Before support') }}<input name="before_value" type="number" step="0.01" min="0" required></label>
        <label>{{ __('After support') }}<input name="after_value" type="number" step="0.01" min="0" required></label>
        <label>{{ __('Measurement date') }}<input name="measured_at" type="date" max="{{ today()->toDateString() }}" required></label>
        <label class="sm:col-span-2">{{ __('Measurement source and notes') }}<textarea name="evidence_notes" required maxlength="5000"></textarea></label>
        <button class="bg-orange-500 text-white border rounded-xl p-3">{{ __('Record measured outcome') }}</button>
    </form>
</section>
