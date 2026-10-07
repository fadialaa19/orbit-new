<form method="POST" action="{{ route('admin.funds.methods.update', $method) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
    @csrf @method('PUT')
    <input name="name" value="{{ $method->name }}" required class="border p-3 rounded-xl">
    <textarea name="instructions" class="w-full border p-3 rounded-xl">{{ $method->instructions }}</textarea>
    <label>{{ __('الشعار أو الأيقونة') }}<input name="icon" type="file" accept=".jpg,.jpeg,.png,.webp"></label>
    <label>{{ __('الترتيب') }}<input name="sort_order" type="number" value="{{ $method->sort_order }}" min="0" required class="border p-3 rounded-xl"></label>
    <div class="flex flex-wrap gap-3">@foreach(\App\Services\FundMoney::CURRENCIES as $currency)<label><input name="currencies[]" type="checkbox" value="{{ $currency }}" @checked(in_array($currency, $method->currencies ?? []))> {{ $currency }}</label>@endforeach</div>
    <label><input name="is_active" type="checkbox" @checked($method->is_active)> {{ __('مفعل') }}</label>
    <label><input name="is_recommended" type="checkbox" value="1" @checked($method->is_recommended)> {{ __('Recommended payment method') }}</label>
    @include('support.finance.confirm')<button class="border p-3 rounded-xl">{{ __('حفظ') }}</button>
</form>
