<form method="POST" enctype="multipart/form-data" action="{{ route('admin.funds.accounts.update', $account) }}" class="mt-4 space-y-3">
    @csrf @method('PUT')
    <div class="grid sm:grid-cols-2 gap-3">@foreach(['holder' => __('صاحب الحساب'), 'number' => __('رقم الحساب أو المحفظة'), 'iban' => 'IBAN', 'swift' => 'SWIFT', 'country' => __('الدولة')] as $field => $label)<label>{{ $label }}<input name="{{ $field }}" value="{{ $account->$field }}" @required($field === 'holder') class="block w-full border p-3 rounded-xl"></label>@endforeach</div>
    <textarea name="instructions" class="w-full border p-3 rounded-xl">{{ $account->instructions }}</textarea>
    <div class="flex flex-wrap gap-3">@foreach($accountCampaigns as $allowedCampaign)<label><input name="campaign_ids[]" type="checkbox" value="{{ $allowedCampaign->id }}" @checked(in_array($allowedCampaign->id, $account->campaign_ids ?? []))> {{ $allowedCampaign->title }}</label>@endforeach</div>
    <label><input name="is_active" type="checkbox" @checked($account->is_active)> {{ __('مفعل') }}</label>
    <label>{{ __('Receiving account QR code') }}<input type="file" name="qr" accept=".jpg,.jpeg,.png,.webp"></label>
    @include('support.finance.confirm')<button class="border p-3 rounded-xl">{{ __('حفظ') }}</button>
</form>
