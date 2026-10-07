@if($can('finance-receipts') && in_array($donation->status, ['approved', 'partially_refunded']))
<form action="{{ route('admin.funds.donations.receipts', $donation) }}" method="POST" class="border rounded-2xl p-5 space-y-3">@csrf
<h3 class="font-bold">{{ __('Correct or void receipt') }}</h3><p>{{ __('Receipt changes create a new version and preserve the original. Amounts and financial balances cannot be edited here.') }}</p>
<input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}"><select name="action" class="border rounded-xl p-3"><option value="reissue">{{ __('Reissue receipt') }}</option><option value="void">{{ __('Void receipt') }}</option></select>
@foreach(['donor_name' => __('الاسم'), 'payment_method' => __('طريقة الدفع'), 'transaction_reference' => __('رقم مرجع التحويل')] as $field => $label)<label class="block">{{ $label }}<input name="{{ $field }}" class="border rounded-xl p-3" placeholder="{{ __('Keep original value') }}"></label>@endforeach
<input name="reason" required placeholder="{{ __('سبب التغيير') }}" class="w-full border rounded-xl p-3">@include('support.finance.confirm')<button class="border rounded-xl p-3">{{ __('حفظ') }}</button>
</form>
@endif
