<section class="bg-white border rounded-2xl p-6 space-y-4">
    <h2 class="font-bold text-xl">{{ __('Applicant timeline') }}</h2>
    <ol class="space-y-4">
        @foreach($application->events->sortBy('id') as $event)
            @php
                $labels = ['submitted'=>'Application submitted','review_completed'=>'Review completed','contacted'=>'Contacted','merged'=>'Duplicate merge'];
                $label = $labels[$event->event] ?? null;
                if ($event->event === 'workflow_updated') {
                    $state = $event->metadata['after']['status'] ?? '';
                    $prior = $event->metadata['before']['status'] ?? '';
                    $label = $state !== $prior ? match ($state) {'under_review'=>'First review', 'needs_information'=>'More information requested', 'accepted','rejected'=>'Decision', 'archived'=>'Archive', default=>'Workflow updated'} : null;
                    if ($prior === 'archived' && $state !== 'archived') $label = 'Restore';
                    $assignmentChanged = ($event->metadata['after']['assigned_to'] ?? null) !== ($event->metadata['before']['assigned_to'] ?? null);
                }
            @endphp
            @if($label)<li class="flex gap-3 items-start"><span class="rounded-full bg-orange-100 text-orange-600 px-3 py-1" aria-hidden="true">•</span><div><strong>{{ __($label) }}</strong><p class="text-sm text-slate-500">{{ $event->created_at }}</p>@if($event->event === 'workflow_updated')<p>{{ __(str_replace('_',' ', $event->metadata['after']['status'] ?? '')) }}</p>@endif</div></li>@endif
            @if($event->event === 'workflow_updated' && $assignmentChanged)<li class="flex gap-3 items-start"><span class="rounded-full bg-orange-100 text-orange-600 px-3 py-1" aria-hidden="true">•</span><div><strong>{{ __('Project assigned') }}</strong><p class="text-sm text-slate-500">{{ $event->created_at }}</p></div></li>@endif
        @endforeach
    </ol>
</section>
<details class="bg-white border rounded-2xl p-6 space-y-4">
    <summary class="font-bold">{{ __('Audit log') }}</summary>
    @foreach($application->events->sortByDesc('id') as $event)<article class="orbit-record mt-3"><p>{{ $event->created_at }} · {{ __(str_replace('_', ' ', $event->event)) }} · #{{ $event->user_id }}</p>@if($event->metadata)<details><summary>{{ __('Details') }}</summary><pre class="whitespace-pre-wrap break-all" dir="ltr">{{ json_encode($event->metadata, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></details>@endif</article>@endforeach
</details>
