@extends('layouts.app')
@section('title', $campaign->title)
@section('content')
<div class="orbit-ui">
@if($campaign->shows('impact') && $impact->isNotEmpty())<section class="max-w-6xl mx-auto px-5 pt-10 space-y-4"><h2 class="font-black text-2xl">{{ __('Impact') }}</h2>@foreach($impact as $record)<article class="border rounded-2xl p-5"><strong>{{ $record->reference }}</strong><p class="whitespace-pre-line">{{ $record->public_summary }}</p></article>@endforeach</section>@endif
<div class="max-w-6xl mx-auto py-14 px-5 space-y-8">
    <a href="{{ route('support.funds.index') }}" class="text-gold-600">{{ __('كل الحملات') }}</a>
    <header class="bg-navy-900 text-white rounded-3xl p-8 space-y-5">
        @if($campaign->cover_path)<img src="{{ \Storage::disk('public')->url($campaign->cover_path) }}" class="w-full max-h-80 object-cover rounded-2xl" alt="">@endif
        <h1 class="font-black text-3xl">{{ app()->getLocale() === 'en' ? ($campaign->title_en ?: $campaign->title) : $campaign->title }}</h1><p class="whitespace-pre-line leading-8">{{ app()->getLocale() === 'en' ? ($campaign->description_en ?: $campaign->description) : $campaign->description }}</p>
        @if($campaign->shows('amounts'))<p dir="ltr">{{ \App\Services\FundMoney::display($totals['raised']) }} / {{ \App\Services\FundMoney::display($campaign->goal_minor) }} {{ $campaign->currency }}</p>@endif
        @if($campaign->shows('progress'))<progress class="w-full accent-orange-500" value="{{ $totals['raised'] }}" max="{{ $campaign->goal_minor }}"></progress>@endif
        @if($campaign->shows('transparency'))<div class="grid grid-cols-3 gap-3">@foreach(['allocated' => __('مخصص للدعم'), 'spent' => __('تم إنفاقه'), 'available' => __('متاح للدعم')] as $keyName => $label)<article class="bg-white/10 rounded-xl p-4"><p>{{ $label }}</p><strong dir="ltr">{{ \App\Services\FundMoney::display($totals[$keyName]) }} {{ $campaign->currency }}</strong></article>@endforeach</div><p>{{ __('Donors count') }}: {{ $transparency['donors'] }} @if($campaign->shows('beneficiaries')) · {{ __('Beneficiaries') }}: {{ $transparency['beneficiaries'] }} @endif · {{ __('Last financial update') }}: <bdi>{{ $transparency['updated_at'] ?? __('Unavailable') }}</bdi></p>@endif
        <p>{{ $campaign->overflow_rule === 'stop' ? __('تتوقف الحملة عند بلوغ الهدف.') : __('تسمح هذه الحملة بتجاوز الهدف لدعم غرضها التعليمي.') }}</p>
    </header>
    @include('support.finance.milestones')
    @if(session('success'))<p role="status" class="bg-emerald-50 text-emerald-800 p-6 rounded-xl">{{ session('success') }}</p>@endif
    @if($errors->any())<div role="alert" class="text-rose-600">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <section class="space-y-5"><h2 class="font-black text-2xl">{{ __('طرق الدفع وحسابات الاستلام') }}</h2><div class="grid sm:grid-cols-2 gap-4">@foreach($accounts as $account)<article class="bg-white dark:bg-navy-800 border rounded-2xl p-6 space-y-2">@if($account->method->icon_path)<img src="{{ \Storage::disk('public')->url($account->method->icon_path) }}" alt="" class="h-12 w-12 object-contain">@endif<h3 class="font-bold">{{ $account->method->name }}</h3><p>{{ $account->holder }}</p><p dir="ltr">{{ $account->number }} {{ $account->iban }} {{ $account->swift }}</p><p>{{ $account->currency }}</p><p class="whitespace-pre-line">{{ $account->instructions ?: $account->method->instructions }}</p></article>@endforeach</div></section>
    @if(!$acceptingDonations)<p role="status" class="bg-emerald-50 text-emerald-800 p-5 rounded-xl">{{ __('This campaign has reached its funding goal.') }}</p>
    @elseif($accounts->isNotEmpty())
    <form action="{{ route('support.funds.donate', $campaign) }}" method="POST" enctype="multipart/form-data" class="bg-white dark:bg-navy-800 border rounded-3xl p-6 sm:p-8 space-y-5">
        @csrf <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $key) }}"><input name="website_fax" tabindex="-1" class="hidden" autocomplete="off" aria-hidden="true">
        <h2 class="font-black text-2xl">{{ __('إرسال بيانات التحويل للمراجعة') }}</h2><p>{{ __('حوّل المبلغ إلى حساب الاستلام المختار، ثم أرفق إثبات التحويل. لا يتم الدفع أو التحويل تلقائياً داخل هذه الصفحة.') }}</p>
        <div class="grid sm:grid-cols-2 gap-4">
            @foreach(['name' => __('الاسم'), 'email' => __('البريد الإلكتروني'), 'phone' => __('الهاتف'), 'country' => __('الدولة'), 'amount' => __('المبلغ المرسل فعلياً'), 'transaction_reference' => __('رقم مرجع التحويل'), 'sender_account' => __('حساب أو محفظة المرسل'), 'account_holder' => __('اسم صاحب الحساب')] as $field => $label)<label>{{ $label }}<input name="{{ $field }}" value="{{ old($field) }}" type="{{ $field === 'email' ? 'email' : 'text' }}" @required(in_array($field, ['name', 'email', 'amount', 'transaction_reference'])) class="block w-full border rounded-xl p-3"></label>@endforeach
            <label>{{ __('نوع الداعم') }}<select name="type" class="block w-full border rounded-xl p-3">@foreach(['individual' => __('فرد'), 'company' => __('شركة'), 'foundation' => __('مؤسسة'), 'organization' => __('منظمة')] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
            <label>{{ __('العملة') }}<select name="currency" class="block w-full border rounded-xl p-3">@foreach($accounts->pluck('currency')->unique() as $currency)<option>{{ $currency }}</option>@endforeach</select></label>
            <label>{{ __('حساب الاستلام') }}<select name="receiving_account_id" required class="block w-full border rounded-xl p-3">@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->method->name }} · {{ $account->holder }} · {{ $account->currency }}</option>@endforeach</select></label>
            <label>{{ __('تاريخ التحويل') }}<input name="transfer_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('transfer_date') }}" class="block w-full border rounded-xl p-3"></label>
        </div>
        <label class="block">{{ __('إثبات التحويل — 3 ميغا كحد أقصى') }}<input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,.webp" required class="block mt-3"></label>
        <label class="block">{{ __('رسالة دعم') }}<textarea name="message" class="w-full border rounded-xl p-3">{{ old('message') }}</textarea></label>
        <label class="block"><input type="checkbox" name="anonymous" value="1"> {{ __('تبرع باسم مجهول') }}</label>
        <div class="flex flex-wrap gap-4">@foreach(['public_name' => __('أوافق على عرض اسمي'), 'public_amount' => __('أوافق على عرض المبلغ'), 'public_message' => __('أوافق على نشر رسالة الدعم')] as $field => $label)<label><input name="{{ $field }}" type="checkbox" value="1"> {{ $label }}</label>@endforeach</div>
        <label class="block"><input name="consent" type="checkbox" value="1" required> {{ __('أؤكد صحة بيانات التحويل وأوافق على مراجعتها وفق سياسة الخصوصية.') }}</label>
        <button class="bg-gold-600 text-white rounded-xl px-6 py-3">{{ __('إرسال للمراجعة') }}</button>
    </form>
    @else<p>{{ __('لم تُفعّل طرق الدفع لهذه الحملة بعد.') }}</p>@endif
    @if($campaign->shows('donors'))<section class="space-y-4"><h2 class="font-black text-2xl">{{ __('رسائل الداعمين') }}</h2>@foreach($donations as $donation)<article class="border rounded-2xl p-5"><p class="font-bold">{{ !$donation->donor->anonymous && !($donation->consent['anonymous'] ?? false) && ($donation->consent['public_name'] ?? false) ? ($donation->donor->public_name ?: $donation->donor->name) : __('داعم مجهول') }}</p>@if($campaign->shows('donor_amounts') && ($donation->consent['public_amount'] ?? false))<p>{{ \App\Services\FundMoney::display((int) $donation->verified_minor - (int) $donation->refunded_minor) }} {{ $donation->original_currency }}</p>@endif @if($campaign->shows('messages') && ($donation->consent['public_message'] ?? false))<p>{{ $donation->message }}</p>@endif</article>@endforeach</section>@endif
    @if($campaign->shows('updates') && $updates->isNotEmpty())<section class="space-y-4"><h2 class="font-black text-2xl">{{ __('Campaign updates') }}</h2>@foreach($updates as $update)<article class="border rounded-2xl p-5"><h3 class="font-bold">{{ $update->title }}</h3><p class="whitespace-pre-line">{{ $update->body }}</p><bdi>{{ $update->created_at }}</bdi></article>@endforeach</section>@endif
    @if($campaign->shows('partners') && $partners->isNotEmpty())<section class="space-y-4"><h2 class="font-black text-2xl">{{ __('Partners') }}</h2><div class="flex flex-wrap gap-4">@foreach($partners as $partner)<article class="border rounded-2xl p-5">@if($partner->logo_path)<img src="{{ \Storage::disk('public')->url($partner->logo_path) }}" alt="" class="h-16 object-contain">@endif @if($partner->website)<a href="{{ $partner->website }}" rel="noopener noreferrer" target="_blank">{{ $partner->public_name }}</a>@else {{ $partner->public_name }} @endif</article>@endforeach</div></section>@endif
</div>
</div>
@endsection
