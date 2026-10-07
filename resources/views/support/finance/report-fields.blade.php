<div class="grid sm:grid-cols-2 gap-3">
<select name="donor" class="border p-3 rounded-xl"><option value="">{{ __('Donor') }}</option>@foreach($donors as $donor)<option value="{{ $donor->id }}">{{ $donor->name }}</option>@endforeach</select>
<select name="account" class="border p-3 rounded-xl"><option value="">{{ __('حساب الاستلام') }}</option>@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->holder }} · {{ $account->currency }}</option>@endforeach</select>
<select name="method" class="border p-3 rounded-xl"><option value="">{{ __('طريقة الدفع') }}</option>@foreach(\App\Models\FundPaymentMethod::orderBy('name')->get() as $method)<option value="{{ $method->id }}">{{ $method->name }}</option>@endforeach</select>
<input name="country" placeholder="{{ __('Country') }}" class="border p-3 rounded-xl"><input name="reviewer" type="number" min="1" placeholder="{{ __('Reviewer ID') }}" class="border p-3 rounded-xl">
<input name="min_amount" placeholder="{{ __('Minimum verified amount') }}" class="border p-3 rounded-xl"><input name="max_amount" placeholder="{{ __('Maximum verified amount') }}" class="border p-3 rounded-xl">
<select name="currency" class="border p-3 rounded-xl"><option value="">{{ __('Currency') }}</option>@foreach(\App\Services\FundMoney::CURRENCIES as $currency)<option>{{ $currency }}</option>@endforeach</select>
<select name="status" class="border p-3 rounded-xl"><option value="">{{ __('Status') }}</option>@foreach(['pending_review','under_review','needs_update','waiting_second_approval','approved','partially_refunded','refunded','rejected','cancelled'] as $status)<option value="{{ $status }}">{{ __(str_replace('_',' ',$status)) }}</option>@endforeach</select>
</div>
<div class="flex flex-wrap gap-3">@foreach(['student_campaign','has_refunds','pledges','matching','allocations','impact','reconciliation_differences'] as $filter)<label><input name="{{ $filter }}" type="checkbox" value="1"> {{ __($filter) }}</label>@endforeach</div>
