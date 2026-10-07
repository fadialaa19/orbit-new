<details class="bg-white border rounded-2xl p-6 space-y-4">
    <summary class="font-bold">{{ __('Temporary student campaign limit overrides') }}</summary>
    <p>{{ __('Overrides change campaign limits only. Account verification and campaign review remain required.') }}</p>
    <form action="{{ route('admin.funds.student-overrides.store') }}" method="POST" class="grid sm:grid-cols-2 gap-4">@csrf
        <label>{{ __('Student ID') }}<input type="number" name="student_id" min="1" required class="block w-full border rounded-xl p-3"></label>
        <label>{{ __('Maximum campaign amount in the configured student currency') }}<input name="maximum" class="block w-full border rounded-xl p-3"></label>
        <label>{{ __('Maximum active campaigns') }}<input type="number" name="max_active" min="1" max="100" class="block w-full border rounded-xl p-3"></label>
        <label>{{ __('Maximum yearly campaigns') }}<input type="number" name="max_yearly" min="1" max="1000" class="block w-full border rounded-xl p-3"></label>
        <label>{{ __('Expires at') }}<input type="datetime-local" name="expires_at" required class="block w-full border rounded-xl p-3"></label>
        <label>{{ __('Reason') }}<textarea name="reason" required maxlength="2000" class="block w-full border rounded-xl p-3"></textarea></label>
        @include('support.finance.confirm')
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('Save temporary override') }}</button>
    </form>
    @foreach($studentOverrides as $override)
        <div class="border rounded-xl p-4 space-y-3">
            <p>{{ $override->name }} #{{ $override->student_id }} · <bdi>{{ $override->expires_at }}</bdi></p>
            <p>{{ $override->reason }}</p>
            <p>{{ __('Maximum amount') }}: {{ $override->maximum_minor === null ? __('Use global limit') : \App\Services\FundMoney::display($override->maximum_minor) }} · {{ __('Maximum active campaigns') }}: {{ $override->max_active ?? __('Use global limit') }} · {{ __('Maximum yearly campaigns') }}: {{ $override->max_yearly ?? __('Use global limit') }}</p>
            @if(!$override->revoked_at && \Carbon\Carbon::parse($override->expires_at)->isFuture())
                <form method="POST" action="{{ route('admin.funds.student-overrides.revoke', $override->id) }}" class="space-y-3">@csrf
                    <input name="reason" required maxlength="2000" placeholder="{{ __('Reason') }}" class="border rounded-xl p-3">
                    @include('support.finance.confirm')
                    <button class="bg-red-600 text-white rounded-xl p-3">{{ __('Revoke override') }}</button>
                </form>
            @else <p>{{ __('Expired or revoked') }}</p> @endif
        </div>
    @endforeach
</details>
