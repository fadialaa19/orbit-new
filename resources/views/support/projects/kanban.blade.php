<p data-kanban-alert role="alert" hidden></p>
<div x-show="view === 'kanban'" x-cloak data-project-kanban data-reason-prompt="{{ __('سبب القرار مطلوب') }}" data-failed-message="{{ __('Unable to move the project. The previous position has been restored.') }}" class="space-y-3">
    <p>{{ __('The board shows the applications on the current page. Drag a card to change its status.') }}</p>
    <div class="flex gap-4 overflow-x-auto pb-4">
    @foreach(array_diff($statuses, ['archived']) as $column)
        <section data-project-column="{{ $column }}" class="min-w-64 w-64 bg-slate-50 border rounded-2xl p-4 space-y-3 shrink-0">
            <h2 class="font-bold">{{ __(str_replace('_', ' ', $column)) }}</h2>
            <div data-column-cards class="space-y-3 min-h-32">
                @foreach($applications->where('status', $column) as $card)
                    <a href="{{ route('admin.projects.show', $card) }}" data-project-card="{{ $card->id }}" data-status="{{ $card->status }}" data-move-url="{{ route('admin.projects.move', $card) }}" draggable="{{ auth()->user()->isSuperAdmin() || in_array('project-support', auth()->user()->permissions ?? []) ? 'true' : 'false' }}" class="block bg-white border rounded-xl p-4 space-y-2"><h3 class="font-bold">{{ $card->project_name }}</h3><p class="text-xs">{{ $card->reference }}</p><p>{{ $card->reviewer?->name }}</p><p class="text-xs {{ $card->submitted_at?->diffInDays(now()) >= $options['overdue_days'] ? 'text-rose-600' : 'text-slate-500' }}">{{ $card->submitted_at?->diffForHumans() }}</p></a>
                @endforeach
            </div>
        </section>
    @endforeach
    </div>
</div>
