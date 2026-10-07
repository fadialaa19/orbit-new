@php($manager = auth()->user()->isSuperAdmin() || in_array('project-support', auth()->user()->permissions ?? []))
@if($manager && $application->status !== 'merged')
<details class="bg-white border rounded-2xl p-6 mb-6"><summary class="font-bold cursor-pointer">{{ __('Duplicate merge') }}</summary>
    <form action="{{ route('admin.projects.merge', $application) }}" method="POST" class="space-y-3 mt-4">@csrf<input name="target_id" type="number" min="1" required placeholder="{{ __('Target application ID') }}" class="border rounded-xl p-3"><input name="reason" required placeholder="{{ __('سبب القرار') }}" class="border rounded-xl p-3"><p>{{ __('Files, notes and contacts move to the main application. Original records and reviews remain preserved.') }}</p><button class="border rounded-xl p-3">{{ __('Merge') }}</button></form>
</details>
@endif
@if($application->status === 'accepted')
<details class="bg-white border rounded-2xl p-6 mb-6" @if($supported) open @endif><summary class="font-black text-xl cursor-pointer">{{ __('Supported project') }}</summary>
    <div class="space-y-5 mt-5">
    @if($manager)
    <form action="{{ route('admin.projects.support', $application) }}" method="POST" class="space-y-3">@csrf
        <select name="status" class="border rounded-xl p-3">@foreach(['active', 'paused', 'completed', 'closed'] as $status)<option value="{{ $status }}" @selected(($supported->status ?? 'active') === $status)>{{ __($status) }}</option>@endforeach</select>
        <textarea name="objectives_text" required placeholder="{{ __('Objectives, one per line') }}" class="w-full border rounded-xl p-3">{{ implode("\n", json_decode($supported->objectives ?? '[]', true) ?? []) }}</textarea>
        <textarea name="outcome_metrics_text" placeholder="{{ __('Outcome metrics, one per line') }}" class="w-full border rounded-xl p-3">{{ implode("\n", json_decode($supported->outcome_metrics ?? '[]', true) ?? []) }}</textarea>
        <textarea name="next_step" placeholder="{{ __('Next step') }}" class="w-full border rounded-xl p-3">{{ $supported->next_step ?? '' }}</textarea>
        <textarea name="outcome_summary" placeholder="{{ __('Outcome summary') }}" class="w-full border rounded-xl p-3">{{ $supported->outcome_summary ?? '' }}</textarea>
        <button class="bg-orange-500 text-white border rounded-xl p-3">{{ __('Save support plan') }}</button>
    </form>
    @elseif($supported)<p>{{ $supported->next_step }}</p><p>{{ $supported->outcome_summary }}</p>@endif
    @if($supported)
        <h3 class="font-bold">{{ __('Milestones') }}</h3>
        @foreach($milestones as $milestone)<article class="border rounded-xl p-4 space-y-3"><h4>{{ $milestone->title }} · {{ $milestone->target_date }} · {{ __($milestone->status) }}</h4><p>{{ $milestone->description }}</p><p>{{ $milestone->outcome }}</p>@if($milestone->status !== 'completed')<form action="{{ route('admin.projects.milestones.complete', [$application, $milestone->id]) }}" method="POST" class="flex flex-wrap gap-3">@csrf<select name="status" class="border rounded-xl p-3">@foreach(['planned','in_progress','completed','blocked','cancelled'] as $state)<option value="{{ $state }}" @selected($state === $milestone->status)>{{ __(str_replace('_',' ',$state)) }}</option>@endforeach</select><input name="outcome" placeholder="{{ __('Outcome') }}" class="border rounded-xl p-3"><button class="border rounded-xl p-3">{{ __('حفظ') }}</button></form>@endif</article>@endforeach
        <form action="{{ route('admin.projects.milestones.store', $application) }}" method="POST" class="space-y-3">@csrf<input name="title" required placeholder="{{ __('Title') }}" class="border rounded-xl p-3"><input name="target_date" type="date" class="border rounded-xl p-3"><textarea name="description" placeholder="{{ __('Description') }}" class="w-full border rounded-xl p-3"></textarea><button class="border rounded-xl p-3">{{ __('Add milestone') }}</button></form>
        <h3 class="font-bold">{{ __('Support activities') }}</h3>
        @foreach($activities as $activity)<article class="border rounded-xl p-4"><p>{{ __($activity->type) }} · {{ $activity->activity_date }} · {{ $activity->performer_name ?? ('#'.$activity->user_id) }}</p><p>{{ $activity->description }}</p><p>{{ $activity->related_organization }} · {{ $activity->result }}</p></article>@endforeach
        <form action="{{ route('admin.projects.activities.store', $application) }}" method="POST" class="space-y-3">@csrf<select name="type" class="border rounded-xl p-3">@foreach(\App\Http\Controllers\Admin\AdminProjectSupportController::ACTIVITY_TYPES as $type)<option value="{{ $type }}">{{ __($type) }}</option>@endforeach</select><input name="activity_date" type="date" required class="border rounded-xl p-3"><input name="related_organization" placeholder="{{ __('Related organization') }}" class="border rounded-xl p-3"><textarea name="description" required placeholder="{{ __('Description') }}" class="w-full border rounded-xl p-3"></textarea><textarea name="result" placeholder="{{ __('Result') }}" class="w-full border rounded-xl p-3"></textarea><button class="border rounded-xl p-3">{{ __('Record support activity') }}</button></form>
        @include('support.projects.outcome-measurements')
    @endif
    </div>
</details>
@endif
