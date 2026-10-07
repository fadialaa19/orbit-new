<div class="grid sm:grid-cols-2 gap-3">
    @foreach(['title' => __('العنوان بالعربية'), 'title_en' => __('العنوان بالإنجليزية')] as $field => $label)
        <label>{{ $label }}<input name="{{ $field }}" value="{{ $campaign->$field }}" @required($field === 'title') class="block w-full border p-3 rounded-xl"></label>
    @endforeach
    <label>{{ __('الهدف المالي') }}<input name="amount" value="{{ \App\Services\FundMoney::display($campaign->goal_minor) }}" required class="block w-full border p-3 rounded-xl"></label>
    <label>{{ __('موعد انتهاء الحملة') }}<input name="ends_at" type="datetime-local" value="{{ $campaign->ends_at?->format('Y-m-d\TH:i') }}" class="block w-full border p-3 rounded-xl"></label>
</div>
<textarea name="description" required class="w-full border p-3 rounded-xl">{{ $campaign->description }}</textarea>
<textarea name="description_en" class="w-full border p-3 rounded-xl">{{ $campaign->description_en }}</textarea>
<select name="overflow_rule" class="border p-3 rounded-xl"><option value="stop" @selected($campaign->overflow_rule === 'stop')>{{ __('التوقف عند الهدف') }}</option><option value="overfund" @selected($campaign->overflow_rule === 'overfund')>{{ __('السماح بتجاوز الهدف') }}</option><option value="transfer_campaign" @selected($campaign->overflow_rule === 'transfer_campaign')>{{ __('Transfer excess to another campaign') }}</option><option value="transfer_general" @selected($campaign->overflow_rule === 'transfer_general')>{{ __('Transfer excess to the general fund') }}</option></select>

@include('support.finance.overflow-destination', ['selectedDestination' => $campaign->overflow_campaign_id])

<label class="block">{{ __('Short description in Arabic') }}<textarea name="short_description" maxlength="500" class="block w-full border rounded-xl p-3">{{ $campaign->short_description }}</textarea></label>
<label class="block">{{ __('Short description in English') }}<textarea name="short_description_en" maxlength="500" class="block w-full border rounded-xl p-3">{{ $campaign->short_description_en }}</textarea></label>
<label class="block">{{ __('غلاف الحملة') }}<input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp"></label>

<label>{{ __('Campaign icon') }}<input type="file" name="icon" accept=".jpg,.jpeg,.png,.webp"></label>
