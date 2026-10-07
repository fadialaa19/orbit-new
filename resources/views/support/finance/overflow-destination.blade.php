<label class="block">{{ $destinationLabel ?? __('Excess destination campaign') }}
    <select name="{{ $destinationField ?? 'overflow_campaign_id' }}" class="block w-full border rounded-xl p-3">
        <option value="">{{ __('Select a campaign') }}</option>
        @foreach($accountCampaigns as $destination)
            <option value="{{ $destination->id }}" @selected((int) $selectedDestination === $destination->id)>{{ $destination->title }}</option>
        @endforeach
    </select>
    <small>{{ __('The destination must be approved, active, and use the same currency.') }}</small>
</label>
