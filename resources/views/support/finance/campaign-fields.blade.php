<div class="grid sm:grid-cols-2 gap-3">
    @foreach(['title' => __('العنوان بالعربية'), 'title_en' => __('العنوان بالإنجليزية')] as $field => $label)
        <label>{{ $label }}<input name="{{ $field }}" value="{{ $campaign->$field }}" @required($field === 'title') class="block w-full border p-3 rounded-xl"></label>
    @endforeach
    <label>{{ __('الهدف المالي') }}<input name="amount" value="{{ \App\Services\FundMoney::display($campaign->goal_minor) }}" required class="block w-full border p-3 rounded-xl"></label>
    <label>{{ __('موعد انتهاء الحملة') }}<input name="ends_at" type="datetime-local" value="{{ $campaign->ends_at?->format('Y-m-d\TH:i') }}" class="block w-full border p-3 rounded-xl"></label>
</div>
<textarea name="description" required class="w-full border p-3 rounded-xl">{{ $campaign->description }}</textarea>
<textarea name="description_en" class="w-full border p-3 rounded-xl">{{ $campaign->description_en }}</textarea>
<select name="overflow_rule" class="border p-3 rounded-xl"><option value="stop" @selected($campaign->overflow_rule === 'stop')>{{ __('التوقف عند الهدف') }}</option><option value="overfund" @selected($campaign->overflow_rule === 'overfund')>{{ __('السماح بتجاوز الهدف') }}</option></select>
