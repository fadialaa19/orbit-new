<details class="bg-white border rounded-2xl p-6">
    <summary class="font-bold">{{ __('Project configuration audit') }}</summary>
    <div class="overflow-x-auto"><table class="w-full"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Actor') }}</th><th>{{ __('Event') }}</th><th>{{ __('Details') }}</th></tr></thead><tbody>@forelse($configurationEvents as $event)<tr><td>{{ $event->created_at }}</td><td>{{ $event->actor_name ?? $event->user_id }}</td><td>{{ __($event->action) }} · {{ __($event->entity_type) }} #{{ $event->entity_id }}</td><td><details><summary>{{ __('Before and after') }}</summary><pre class="whitespace-pre-wrap break-all" dir="ltr">{{ $event->before }}
{{ $event->after }}</pre></details></td></tr>@empty<tr><td colspan="4">{{ __('No configuration changes recorded yet') }}</td></tr>@endforelse</tbody></table></div>
</details>
