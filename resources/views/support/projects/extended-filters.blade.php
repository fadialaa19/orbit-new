<label>{{ __('المراحل') }}<select name="stage"><option value="">—</option>@foreach($options['stages'] as $value)<option value="{{ $value }}" @selected(request('stage') === $value)>{{ __($value) }}</option>@endforeach</select></label>
<label>{{ __('أنواع الدعم') }}<select name="support_type"><option value="">—</option>@foreach($options['support_types'] as $value)<option value="{{ $value }}" @selected(request('support_type') === $value)>{{ __($value) }}</option>@endforeach</select></label>
<label>{{ __('Application rounds') }}<select name="round_id"><option value="">—</option>@foreach($rounds as $round)<option value="{{ $round->id }}" @selected(request('round_id') == $round->id)>{{ $round->name }}</option>@endforeach</select></label>
<label>{{ __('المراجع') }}<select name="reviewer"><option value="">—</option>@foreach($reviewers as $reviewer)<option value="{{ $reviewer->id }}" @selected(request('reviewer') == $reviewer->id)>{{ $reviewer->name }}</option>@endforeach</select></label>
<label>{{ __('الأولوية') }}<select name="priority"><option value="">—</option>@foreach($options['priorities'] as $value)<option value="{{ $value }}" @selected(request('priority') === $value)>{{ __($value) }}</option>@endforeach</select></label>
<label>{{ __('الدولة') }}<input name="country" value="{{ request('country') }}"></label>
<label>{{ __('Tag') }}<input name="tag" value="{{ request('tag') }}"></label>
<label>{{ __('From date') }}<input type="date" name="from" value="{{ request('from') }}"></label>
<label>{{ __('To date') }}<input type="date" name="to" value="{{ request('to') }}"></label>
