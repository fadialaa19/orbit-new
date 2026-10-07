<details class="bg-white border rounded-2xl p-6 space-y-5">
    <summary class="font-bold text-xl">{{ __('Project workflow automations') }}</summary>
    <p>{{ __('Rules apply assignment, priority, tags and follow-up when their conditions match. Acceptance and funding decisions require manual review.') }}</p>
    @foreach($automationRules as $rule)<form action="{{ route('admin.projects.automations.toggle', $rule->id) }}" method="POST" class="flex flex-wrap gap-4 border-b py-4">@csrf
        <strong>{{ $rule->name }}</strong><span>{{ __($rule->trigger) }}</span><label><input name="is_active" type="checkbox" value="1" @checked($rule->is_active)> {{ __('مفعل') }}</label><button class="border rounded-xl p-3">{{ __('حفظ') }}</button>
    </form>@endforeach
    <form action="{{ route('admin.projects.automations.store') }}" method="POST" class="orbit-form-grid">@csrf
        <label>{{ __('Name') }}<input name="name" required maxlength="255"></label>
        <label>{{ __('Trigger') }}<select name="trigger">@foreach(['submitted'=>'Application submitted', 'workflow_updated'=>'Workflow updated', 'review_completed'=>'Review completed'] as $trigger=>$label)<option value="{{ $trigger }}">{{ __($label) }}</option>@endforeach</select></label>
        @foreach(['sector'=>'sectors', 'stage'=>'stages', 'status'=>'statuses'] as $field=>$values)<label>{{ __($field) }}<select name="{{ $field }}"><option value="">{{ __('Any value') }}</option>@foreach($options[$values] as $value)<option value="{{ $value }}">{{ __(str_replace('_', ' ', $value)) }}</option>@endforeach</select></label>@endforeach
        <label>{{ __('Priority') }}<select name="priority"><option value="">{{ __('No change') }}</option>@foreach($options['priorities'] as $value)<option value="{{ $value }}">{{ __($value) }}</option>@endforeach</select></label>
        <label>{{ __('Assign reviewer') }}<select name="assigned_to"><option value="">{{ __('No change') }}</option>@foreach($reviewers as $reviewer)<option value="{{ $reviewer->id }}">{{ $reviewer->name }}</option>@endforeach</select></label>
        <label>{{ __('Add tag') }}<input name="tag" maxlength="100"></label><label>{{ __('Follow up after days') }}<input type="number" name="follow_up_days" min="0" max="365"></label>
        <label><input type="checkbox" name="notify_reviewer" value="1"> {{ __('Notify assigned reviewer') }}</label><label><input type="checkbox" name="is_active" value="1"> {{ __('مفعل') }}</label>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('Save automation rule') }}</button>
    </form>
</details>
