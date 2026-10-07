<details class="bg-white border rounded-2xl p-6 space-y-5">
    <summary class="font-bold text-xl">{{ __('CRM and workflow integrations') }}</summary>
    <p>{{ __('Configure an HTTPS webhook accepted by your CRM or automation service. It receives the project reference, name, sector, stage, status and requested support. Applicant contact details, attachments and internal notes are excluded.') }}</p>
    @if(session('webhook_secret'))<label class="block">{{ __('Copy the signing secret now and configure it on the receiving service.') }}<input readonly value="{{ session('webhook_secret') }}" class="block w-full border rounded-xl p-3" dir="ltr" autocomplete="off"></label>@endif
    @foreach($integrations as $integration)<form method="POST" action="{{ route('admin.projects.integrations.toggle', $integration) }}" class="border-b py-4 space-y-3">@csrf
        <strong>{{ $integration->name }}</strong><p class="break-all" dir="ltr">{{ $integration->url }}</p>
        <label><input name="is_active" type="checkbox" value="1" @checked($integration->is_active)> {{ __('مفعل') }}</label>
        <label>{{ __('كلمة المرور الحالية') }}<input type="password" name="password" required autocomplete="current-password" class="border rounded-xl p-3"></label><button class="border rounded-xl p-3">{{ __('حفظ') }}</button>
    </form>@endforeach
    <form action="{{ route('admin.projects.integrations.store') }}" method="POST" class="orbit-form-grid">@csrf
        <label>{{ __('Name') }}<input name="name" required maxlength="255"></label><label>{{ __('HTTPS webhook endpoint') }}<input type="url" name="url" required maxlength="2000" dir="ltr"></label>
        <label>{{ __('كلمة المرور الحالية') }}<input type="password" name="password" required autocomplete="current-password"></label>
        <label><input name="is_active" type="checkbox" value="1"> {{ __('مفعل') }}</label>
        <label class="orbit-full"><input name="sharing_confirmed" type="checkbox" value="1" required> {{ __('I approve sending the listed project fields to this endpoint.') }}</label>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('Save integration') }}</button>
    </form>
    @if($integrationDeliveries->isNotEmpty())<div class="overflow-x-auto"><table class="w-full"><thead><tr><th>{{ __('Integration') }}</th><th>{{ __('Event') }}</th><th>{{ __('Status') }}</th><th>{{ __('Attempts') }}</th></tr></thead><tbody>@foreach($integrationDeliveries as $delivery)<tr><td>{{ $delivery->name }}</td><td>#{{ $delivery->event_id }}</td><td>{{ __($delivery->status) }} {{ $delivery->last_error }}</td><td>{{ $delivery->attempts }}</td></tr>@endforeach</tbody></table></div>@endif
</details>
