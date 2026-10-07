@extends('layouts.dashboard')
@section('title', __('حملاتي المالية'))
@section('content')
<div class="orbit-ui">
<div class="space-y-6">
    <h1 class="font-black text-2xl">{{ __('حملاتي المالية') }}</h1>
    @if($errors->any())<div role="alert" class="text-rose-600">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @if(session('success'))<p role="status" class="text-emerald-600">{{ session('success') }}</p>@endif
    @foreach($campaigns as $campaign)
    <article class="bg-white border rounded-2xl p-6 space-y-4">
        <h2 class="font-bold text-xl">{{ $campaign->title }} · {{ $campaign->reference }}</h2><p>{{ $campaign->status }}</p>
        @if($campaign->status === 'active' && $campaign->is_visible)<div class="flex flex-wrap gap-3"><a class="text-gold-600" href="{{ route('support.funds.show', $campaign) }}">{{ __('View campaign') }}</a><button type="button" data-copy-url="{{ route('support.funds.show', $campaign) }}" onclick="navigator.clipboard.writeText(this.dataset.copyUrl)">{{ __('Copy link') }}</button>@foreach(['WhatsApp' => 'https://wa.me/?text=', 'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=', 'Telegram' => 'https://t.me/share/url?url=', 'X' => 'https://twitter.com/intent/tweet?url='] as $network => $url)<a href="{{ $url.rawurlencode(route('support.funds.show', $campaign)) }}" target="_blank" rel="noopener noreferrer">{{ $network }}</a>@endforeach</div>@endif
        <form action="{{ route('dashboard.funds.amend', $campaign) }}" method="POST" class="space-y-3">@csrf
            <input name="title" required value="{{ $campaign->title }}" class="w-full border rounded-xl p-3">
            <textarea name="description" required class="w-full border rounded-xl p-3">{{ $campaign->description }}</textarea>
            <textarea name="use_of_funds" required class="w-full border rounded-xl p-3">{{ $campaign->use_of_funds }}</textarea>
            <input name="amount" required value="{{ \App\Services\FundMoney::display($campaign->goal_minor) }}" class="border rounded-xl p-3">
            <input name="ends_at" required type="datetime-local" value="{{ $campaign->ends_at?->format('Y-m-d\TH:i') }}" class="border rounded-xl p-3">
            <button class="bg-gold-600 text-white p-3 rounded-xl">{{ __('إرسال التعديل للمراجعة') }}</button>
        </form>
    </article>
    @endforeach
    @if($options['student_campaigns_enabled'] ?? false)
    <form action="{{ route('dashboard.funds.store') }}" method="POST" enctype="multipart/form-data" class="bg-white border rounded-2xl p-6 space-y-4">@csrf
        <h2 class="font-bold text-xl">{{ __('طلب حملة مالية') }}</h2>
        <p>{{ __('تحتاج حساباً موثقاً وملفاً مكتملاً لإنشاء حملة.') }}</p>
        <input name="title" required placeholder="{{ __('عنوان الحملة') }}" class="w-full border rounded-xl p-3">
        <textarea name="description" required placeholder="{{ __('الغرض من الحملة') }}" class="w-full border rounded-xl p-3"></textarea>
        <textarea name="use_of_funds" required placeholder="{{ __('كيفية استخدام الدعم') }}" class="w-full border rounded-xl p-3"></textarea>
        <input name="amount" required placeholder="{{ __('المبلغ') }}" class="border rounded-xl p-3">
        <input name="currency" readonly value="{{ $options['student_currency'] ?? 'ILS' }}" class="border rounded-xl p-3">
        <input name="ends_at" required type="datetime-local" class="border rounded-xl p-3">
        <label class="block">{{ __('Campaign type') }}<select name="category" class="border rounded-xl p-3">@foreach(\App\Models\FundCampaign::CATEGORIES as $category)<option value="{{ $category }}">{{ __('campaign_type_'.$category) }}</option>@endforeach</select></label>
        <label class="block">{{ __('Related scholarship ID (optional)') }}<input name="scholarship_id" type="number" min="1" class="border rounded-xl p-3"></label>
        <label class="block">{{ __('Private supporting documents') }}<input type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp"><small>{{ __('Up to 8 files, 3 MiB each. Visible only to authorized reviewers.') }}</small></label>
        <label class="block">{{ __('غلاف الحملة') }}<input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp"></label>
        <label class="block"><input name="public_name_consent" type="checkbox" value="1"> {{ __('I consent to showing my name with the campaign') }}</label>
        <label class="block"><input name="public_photo_consent" type="checkbox" value="1"> {{ __('I consent to publishing the uploaded campaign photo') }}</label>
        <label class="block"><input name="public_story_consent" type="checkbox" value="1" required> {{ __('أوافق على نشر قصة الحملة بعد مراجعتها') }}</label>
        <button name="action" value="draft" class="border p-3 rounded-xl">{{ __('Save draft') }}</button><button name="action" value="submit" class="bg-gold-600 text-white p-3 rounded-xl">{{ __('إرسال للمراجعة') }}</button>
    </form>
    @else<p>{{ __('استقبال حملات الطلاب مغلق حالياً') }}</p>@endif
</div>
</div>
@endsection
