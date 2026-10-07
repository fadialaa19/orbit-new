@if($can('finance-matching'))
<form method="POST" action="{{ route('admin.funds.matching.update',$program->id) }}" class="mt-4 space-y-3">@csrf @method('PUT')
<label>{{ __('Matching ratio') }}<input name="ratio" value="{{ $program->ratio_micros/1000000 }}" required class="border p-3 rounded-xl"></label><label>{{ __('Matching budget') }}<input name="maximum" value="{{ \App\Services\FundMoney::display($program->maximum_minor) }}" required class="border p-3 rounded-xl"></label>
<input name="starts_at" type="datetime-local" value="{{ \Carbon\Carbon::parse($program->starts_at)->format('Y-m-d\TH:i') }}" required class="border p-3 rounded-xl"><input name="ends_at" type="datetime-local" value="{{ \Carbon\Carbon::parse($program->ends_at)->format('Y-m-d\TH:i') }}" required class="border p-3 rounded-xl">
<label><input name="is_active" type="checkbox" value="1" @checked($program->is_active)> {{ __('مفعل') }}</label><input name="reason" required placeholder="{{ __('سبب القرار') }}" class="border p-3 rounded-xl">
@include('support.finance.confirm')<button class="border p-3 rounded-xl">{{ __('حفظ') }}</button>
</form>
@endif
