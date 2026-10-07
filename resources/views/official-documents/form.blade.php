<div class="orbit-ui">
<div class="max-w-6xl mx-auto space-y-6 p-6" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
    <h1 class="text-3xl font-black">{{ __('طلب الأوراق الرسمية') }}</h1>
    <p>{{ __('اختر الأوراق والدولة، ثم أكد طلبك للتواصل معنا عبر واتساب.') }}</p>
    @if(!$serviceEnabled)
        <p class="rounded-2xl p-6 bg-slate-100">{{ __('خدمة استخراج الأوراق متوقفة مؤقتاً حالياً.') }}</p>
    @elseif(!auth()->check())
        <a class="inline-block bg-gold-600 text-white rounded-xl px-6 py-3" href="{{ route('login') }}">{{ __('سجل الدخول لطلب الأوراق الرسمية') }}</a>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($documents as $document)
                <article class="bg-white dark:bg-navy-800 p-6 rounded-2xl border"><h2>{{ $document->icon }} {{ $document->title }}</h2><p>{{ $document->description }}</p><p>{{ $document->price }} ILS</p></article>
            @endforeach
        </div>
    @else
        @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
        @if(!$whatsappConfigured)<p role="alert">{{ __('رقم التواصل لم يتم إعداده بعد. يرجى المحاولة لاحقاً.') }}</p>@endif
        <form action="{{ route('dashboard.document-requests.submit') }}" method="POST" class="space-y-6">
            @csrf
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($documents as $document)
                    <label class="block bg-white dark:bg-navy-800 p-6 rounded-2xl border cursor-pointer">
                        <input type="checkbox" name="documents[]" value="{{ $document->id }}" @checked(in_array($document->id, old('documents', [])))>
                        <span class="font-bold">{{ $document->icon }} {{ $document->title }}</span>
                        <p>{{ $document->description }}</p><p class="font-bold text-orange-500">{{ $document->price }} ILS</p>
                    </label>
                @empty<p>{{ __('لا توجد مستندات بعد') }}</p>@endforelse
            </div>
            <label class="block">{{ __('دولة الشحن') }}
                <select name="destination_id" class="w-full border rounded-xl p-3 bg-white dark:bg-navy-800">
                    <option value="">{{ __('بدون شحن') }}</option>
                    @foreach($destinations as $destination)<option value="{{ $destination->id }}" @selected(old('destination_id') == $destination->id)>{{ $destination->country }} — {{ $destination->price }} ILS</option>@endforeach
                </select>
            </label>
            <label class="block">{{ __('ملاحظات') }}<textarea name="notes" maxlength="1000" class="w-full border rounded-xl p-3 bg-white dark:bg-navy-800">{{ old('notes') }}</textarea></label>
            <p>{{ __('سيتم تضمين رقم حسابك وبريدك الإلكتروني في رسالة واتساب.') }} <span dir="ltr">#{{ auth()->id() }}</span></p>
            <button @disabled(!$whatsappConfigured || $documents->isEmpty()) class="bg-gold-600 text-white px-6 py-3 rounded-xl disabled:opacity-50">{{ __('تأكيد الطلب') }}</button>
        </form>
    @endif
</div>

</div>
