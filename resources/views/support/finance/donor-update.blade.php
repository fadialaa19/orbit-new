@if($donation->status === 'needs_update')
<p class="mt-3">{{ $donation->review_note }}</p>
<form method="POST" action="{{ $updateUrl ?? route('support.funds.update', $donation) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
@csrf <input name="update_key" type="hidden" value="{{ \Illuminate\Support\Str::uuid() }}">
<label>{{ __('المبلغ المرسل فعلياً') }}<input name="amount" value="{{ \App\Services\FundMoney::display($donation->claimed_minor) }}" required class="border p-3 rounded-xl"></label>
<label>{{ __('رقم مرجع التحويل') }}<input name="transaction_reference" value="{{ $donation->transaction_reference }}" required class="border p-3 rounded-xl"></label>
<label>{{ __('تاريخ التحويل') }}<input name="transfer_date" type="date" value="{{ $donation->transfer_date?->format('Y-m-d') }}" max="{{ today()->toDateString() }}" required class="border p-3 rounded-xl"></label>
<label class="block">{{ __('إثبات التحويل — 3 ميغا كحد أقصى') }}<input name="evidence" type="file" required accept=".pdf,.jpg,.jpeg,.png,.webp"></label>
<textarea name="notes" placeholder="{{ __('الملاحظات') }}" class="w-full border p-3 rounded-xl">{{ $donation->notes }}</textarea>
<button class="border p-3 rounded-xl">{{ __('إرسال للمراجعة') }}</button>
</form>
@endif
