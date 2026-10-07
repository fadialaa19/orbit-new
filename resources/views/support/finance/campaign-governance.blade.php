<input type="hidden" name="visibility_configured" value="1">
<fieldset class="border rounded-xl p-4 space-y-3">
    <legend>{{ __('Public campaign settings') }}</legend>
    <div class="flex flex-wrap gap-4">@foreach(\App\Models\FundCampaign::VISIBILITY as $field)<label><input type="checkbox" name="visibility[{{ $field }}]" value="1" @checked($campaign->shows($field))> {{ __('campaign_'.$field) }}</label>@endforeach</div>
    <label>{{ __('Start date') }}<input type="datetime-local" name="starts_at" value="{{ $campaign->starts_at?->format('Y-m-d\TH:i') }}" class="border p-3 rounded-xl"></label>
    <p>{{ __('Leave payment selections empty to allow all active eligible accounts.') }}</p>
    <div class="flex flex-wrap gap-4">@foreach($methods as $method)<label><input name="method_ids[]" type="checkbox" value="{{ $method->id }}" @checked(in_array($method->id, $campaign->visibility['method_ids'] ?? []))> {{ $method->name }}</label>@endforeach</div>
    <div class="flex flex-wrap gap-4">@foreach(\App\Services\FundMoney::CURRENCIES as $currency)<label><input name="currencies[]" type="checkbox" value="{{ $currency }}" @checked(in_array($currency, $campaign->visibility['currencies'] ?? []))> {{ $currency }}</label>@endforeach</div>
</fieldset>
