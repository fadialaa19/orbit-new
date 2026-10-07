<form method="POST" action="{{ route('admin.funds.campaigns.milestones', $campaign) }}" class="space-y-3 border-t pt-4">
@csrf <h3 class="font-bold">{{ __('Add campaign milestone') }}</h3>
<input name="title" required placeholder="{{ __('العنوان') }}" class="border p-3 rounded-xl"><input name="amount" required placeholder="{{ __('المبلغ') }}" class="border p-3 rounded-xl">
<textarea name="description" placeholder="{{ __('الوصف') }}" class="w-full border p-3 rounded-xl"></textarea>
<label>{{ __('Beneficiary target') }}<input name="beneficiary_target" type="number" min="1" class="border p-3 rounded-xl"></label><label>{{ __('الترتيب') }}<input name="sort_order" type="number" min="0" value="0" required class="border p-3 rounded-xl"></label>
@include('support.finance.confirm')<button class="border p-3 rounded-xl">{{ __('إضافة') }}</button>
</form>
