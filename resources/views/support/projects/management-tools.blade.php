<details class="bg-white border rounded-2xl p-6">
    <summary class="font-black">{{ __('Project analytics') }}</summary>
    <div class="grid sm:grid-cols-3 gap-4 mt-5">
        @foreach(['total'=>'Total applications', 'week'=>'Applications this week', 'month'=>'Applications this month', 'first_review_hours'=>'Average first review hours', 'decision_hours'=>'Average decision hours'] as $key=>$label)
        <article class="orbit-record"><p>{{ __($label) }}</p><strong class="text-2xl">{{ $analytics[$key] ?? '—' }}</strong></article>
        @endforeach
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-5">
        @foreach(['sectors'=>'المجالات', 'support_types'=>'أنواع الدعم', 'rounds'=>'Application rounds', 'countries'=>'الدولة', 'cities'=>'المدينة', 'referrals'=>'كيف عرفت عن Orbit؟'] as $group=>$label)
        <section class="orbit-record"><h3>{{ __($label) }}</h3>@forelse($analytics[$group] as $name=>$count)<p class="flex justify-between gap-3"><span>{{ $group === 'rounds' ? ($rounds->firstWhere('id', $name)?->name ?? $name) : __($name) }}</span><strong>{{ $count }}</strong></p>@if($group === 'rounds')<p>{{ __('Accepted projects') }}: {{ $analytics['round_statuses'][$name]['accepted'] ?? 0 }} · {{ __('Acceptance rate') }}: {{ $count ? round(($analytics['round_statuses'][$name]['accepted'] ?? 0) / $count * 100, 1) : 0 }}%</p>@endif
@empty<p>—</p>@endforelse</section>
        @endforeach
    </div>
</details>
<section class="bg-white border rounded-2xl p-6 space-y-4">
    <h2>{{ __('Saved views') }}</h2>
    <div class="flex flex-wrap gap-3">@foreach($savedViews as $saved)<div class="flex items-center gap-2"><a class="border rounded-xl p-3" href="{{ route('admin.projects.index', json_decode($saved->filters, true)) }}">{{ $saved->name }}</a><form method="POST" action="{{ route('admin.projects.views.destroy', $saved->id) }}">@csrf @method('DELETE')<button class="text-rose-600" aria-label="{{ __('حذف') }} {{ $saved->name }}">×</button></form></div>@endforeach</div>
    <form method="POST" action="{{ route('admin.projects.views.store') }}" class="flex flex-wrap gap-3">@csrf
        @foreach(request()->only(['q','status','sector','stage','tag','support_type','round_id','from','to','priority','reviewer','country','follow_up','sort']) as $key=>$value)@if(is_scalar($value))<input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">@endif @endforeach
        <input type="hidden" name="filters[sort]" value="{{ request('sort', 'newest') }}">
        <label>{{ __('View name') }}<input name="name" required maxlength="100"></label><button class="border">{{ __('Save current filters') }}</button>
    </form>
</section>
@if(auth()->user()->isSuperAdmin() || in_array('project-support', auth()->user()->permissions ?? []))
<details class="bg-white border rounded-2xl p-6">
    <summary class="font-black">{{ __('Bulk actions') }} · <span x-text="selected.length"></span></summary>
    <form method="POST" action="{{ route('admin.projects.bulk') }}" class="orbit-form-grid mt-5">@csrf
        <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
        <label>{{ __('الإجراء') }}<select name="action"><option value="assign">{{ __('Assign reviewer') }}</option><option value="tag">{{ __('Add tag') }}</option><option value="status">{{ __('الحالة') }}</option><option value="archive">{{ __('Archive') }}</option><option value="restore">{{ __('Restore') }}</option></select></label>
        <label>{{ __('المراجع') }}<select name="reviewer"><option value="">—</option>@foreach($reviewers as $reviewer)<option value="{{ $reviewer->id }}">{{ $reviewer->name }}</option>@endforeach</select></label>
        <label>{{ __('Tag') }}<input name="tag" maxlength="100"></label>
        <label>{{ __('الحالة') }}<select name="status">@foreach($statuses as $status)<option value="{{ $status }}">{{ __(str_replace('_',' ',$status)) }}</option>@endforeach</select></label>
        <label class="orbit-full">{{ __('سبب القرار') }}<textarea name="reason" required maxlength="2000"></textarea></label>
        <label class="orbit-full"><input type="checkbox" name="confirmed" value="1" required> {{ __('Confirm changes to selected applications') }}</label>
        <button class="bg-gold-600" :disabled="!selected.length">{{ __('Apply to selected') }}</button>
        @if(auth()->user()->isSuperAdmin() || in_array('project-export', auth()->user()->permissions ?? []))<a class="border rounded-xl p-3" x-show="selected.length" :href="@js(route('admin.projects.export')).concat('?format=xlsx&ids=', selected.join(','))">{{ __('Export selected') }}</a>@endif
    </form>
</details>
@endif
