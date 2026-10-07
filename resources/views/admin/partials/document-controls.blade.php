<div class="orbit-ui">
<section class="bg-white rounded-2xl border p-6 space-y-5">
    <h2 class="font-black text-xl">{{ __('واتساب ودول الشحن') }}</h2>
    <form method="POST" action="{{ route('admin.official-documents.settings') }}" class="flex flex-wrap gap-3 items-end">
        @csrf
        <label>{{ __('رقم واتساب مع رمز الدولة') }}<input dir="ltr" name="document_whatsapp_number" required value="{{ \App\Models\Setting::get('document_whatsapp_number') }}" placeholder="+970..." class="block border rounded-xl p-3"></label>
        <button class="bg-emerald-600 text-white p-3 rounded-xl">{{ __('حفظ') }}</button>
    </form>
    @foreach($destinations as $destination)
        <div class="flex flex-wrap gap-3">
            <form method="POST" action="{{ route('admin.official-documents.destinations.update', $destination) }}" class="flex flex-wrap gap-3 items-center">
                @csrf @method('PUT')
                <input aria-label="{{ __('الدولة') }}" name="country" value="{{ $destination->country }}" required class="border p-3 rounded-xl">
                <input aria-label="{{ __('السعر') }}" name="price" type="number" min="0" step="0.01" value="{{ $destination->price }}" required class="border p-3 rounded-xl">
                <label><input name="is_active" type="checkbox" @checked($destination->is_active)> {{ __('ظاهر') }}</label>
                <button class="border rounded-xl p-3">{{ __('حفظ') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.official-documents.destinations.destroy', $destination) }}" onsubmit="return confirm(@js(__('هل أنت متأكد من الحذف؟')))">@csrf @method('DELETE')<button class="text-rose-600 p-3">{{ __('حذف') }}</button></form>
        </div>
    @endforeach
    <form method="POST" action="{{ route('admin.official-documents.destinations.store') }}" class="flex flex-wrap gap-3 items-center">
        @csrf
        <input name="country" placeholder="{{ __('دولة جديدة') }}" required class="border p-3 rounded-xl">
        <input name="price" placeholder="{{ __('سعر الشحن بالشيكل') }}" type="number" min="0" step="0.01" required class="border p-3 rounded-xl">
        <input name="is_active" type="hidden" value="1"><button class="bg-gold-600 text-white p-3 rounded-xl">{{ __('إضافة دولة') }}</button>
    </form>
</section>

</div>
