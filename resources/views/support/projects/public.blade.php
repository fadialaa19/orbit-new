@extends('layouts.app')
@section('title', __('قدّم مشروعك إلى Orbit'))
@section('content')
<div class="orbit-ui">
<div class="orbit-public-hero bg-navy-900 text-white py-16 px-5" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<div class="max-w-6xl mx-auto space-y-10">
    <header class="max-w-3xl space-y-5"><p class="text-orange-400 font-bold">Orbit · {{ __('دعم المشاريع') }}</p><h1 class="text-4xl sm:text-5xl font-black">{{ __('فكرتك تستحق فرصة للنمو') }}</h1><p class="text-slate-300 leading-8">{{ __('عرّفنا بمشروعك واحتياجاته. قد يشمل دعم Orbit الإرشاد والتعريف والشراكات والدعم التقني، ولا يقتصر على التمويل.') }}</p><a href="#project-form" class="inline-block bg-gold-600 px-6 py-3 rounded-xl">{{ __('قدّم مشروعك') }}</a></header>
    <div class="grid sm:grid-cols-3 gap-4">@foreach([__('إرشاد وتطوير'), __('تعريف وشراكات'), __('دعم تقني وفرص')] as $support)<article class="border border-white/10 bg-white/5 rounded-2xl p-6">{{ $support }}</article>@endforeach</div>
    <p class="text-slate-300">{{ __('إرسال الطلب لا يضمن القبول أو التمويل أو تقديم الدعم. نتواصل عند الحاجة وبعد المراجعة.') }}</p>
    <a href="{{ route('support.projects.status.access') }}" class="inline-block border border-white/20 rounded-xl px-5 py-3">{{ __('Follow your project application') }}</a>
    @if($round)<section class="border border-white/20 rounded-2xl p-6"><h2 class="text-2xl font-bold">{{ $round->name }}</h2><p class="whitespace-pre-line">{{ $round->description }}</p></section>@endif
    @if(session('success'))<p role="status" class="bg-emerald-900/60 p-5 rounded-xl">{{ session('success') }}</p>@endif
    @if(!\App\Http\Controllers\ProjectSupportController::isOpen($options))
        <section class="border border-white/10 rounded-2xl p-8"><h2 class="font-black text-2xl">{{ __($options['closed_message']) }}</h2>@if($options['opens_at'])<p>{{ __('موعد الفتح المتوقع') }}: {{ $options['opens_at'] }}</p>@endif</section>
    @else
    <form data-draft-owner="{{ auth()->id() ?? hash('sha256', session()->getId()) }}" data-project-draft="{{ $application->exists ? 'resume' : (session('success') ? 'submitted' : 'new') }}" id="project-form" action="{{ route('support.projects.store') }}" method="POST" enctype="multipart/form-data" class="bg-white text-slate-900 rounded-3xl p-6 sm:p-10 space-y-6" x-data="{ step: 1, validateStep() { const fields = this.$refs.form.querySelectorAll('[data-step=&quot;' + this.step + '&quot;] input, [data-step=&quot;' + this.step + '&quot;] textarea, [data-step=&quot;' + this.step + '&quot;] select'); for (const field of fields) { if (!field.checkValidity()) { field.reportValidity(); return; } } this.step = Math.min(4, this.step + 1); } }" x-ref="form" novalidate @submit="if($event.submitter?.value !== 'draft' && !$el.checkValidity()) { $event.preventDefault(); const field = $el.querySelector(':invalid'); step = Number(field.closest('[data-step]').dataset.step); $nextTick(() => field.reportValidity()); }">
        @csrf <input type="hidden" name="round_id" value="{{ $round?->id }}"><input type="hidden" name="submission_key" value="{{ $submissionKey }}"><input type="hidden" name="draft_token" value="{{ $token }}">
        <input name="website_fax" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
        <div class="flex flex-wrap gap-2">@foreach([1 => __('بياناتك'), 2 => __('المشروع'), 3 => __('الدعم المطلوب'), 4 => __('المراجعة والإرسال')] as $n => $label)<button type="button" @click="step = {{ $n }}" class="border rounded-xl px-4 py-2" :class="step === {{ $n }} && 'bg-orange-100'">{{ $n }} · {{ $label }}</button>@endforeach</div>
        @if($errors->any())<div role="alert" class="text-rose-600">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <div data-step="1" x-show="step === 1" class="grid sm:grid-cols-2 gap-4">
            @foreach(['applicant_name' => __('الاسم الكامل'), 'email' => __('البريد الإلكتروني'), 'phone' => __('الهاتف / واتساب'), 'country' => __('الدولة'), 'city' => __('المدينة')] as $field => $label)
                <label>{{ $label }}<input type="{{ $field === 'email' ? 'email' : 'text' }}" name="{{ $field }}" value="{{ old($field, $application->$field) }}" @required(in_array($field, $options['required_fields']) || $field === 'email') class="block w-full border rounded-xl p-3"></label>
            @endforeach
            <label>LinkedIn<input type="url" name="links[personal_linkedin]" value="{{ old('links.personal_linkedin', $application->links['personal_linkedin'] ?? '') }}" dir="ltr"></label><label>{{ __('وسيلة التواصل المفضلة') }}<select name="preferred_contact" class="block w-full border rounded-xl p-3"><option value="email">{{ __('البريد الإلكتروني') }}</option><option value="whatsapp">WhatsApp</option><option value="phone">{{ __('الهاتف') }}</option></select></label>
        </div>
        <div data-step="2" x-show="step === 2" class="grid sm:grid-cols-2 gap-4">
            <label>{{ __('اسم المشروع') }}<input name="project_name" @required(in_array('project_name', $options['required_fields'])) value="{{ old('project_name', $application->project_name) }}" class="block w-full border rounded-xl p-3"></label>
            @foreach(['sector' => __('المجال'), 'stage' => __('مرحلة المشروع')] as $field => $label)
                <label>{{ $label }}<select name="{{ $field }}" @required(in_array($field, $options['required_fields'])) class="block w-full border rounded-xl p-3"><option value="">{{ __('اختر') }}</option>@foreach($options[$field === 'sector' ? 'sectors' : 'stages'] as $value)<option value="{{ $value }}" @selected(old($field, $application->$field) === $value)>{{ __($value) }}</option>@endforeach</select></label>
            @endforeach
            <label>{{ __('عدد أفراد الفريق') }}<input name="team_size" type="number" min="1" value="{{ old('team_size', $application->team_size) }}" class="block w-full border rounded-xl p-3"></label>
            <label>{{ __('سنة بدء المشروع') }}<input name="start_year" type="number" min="1900" max="2100" value="{{ old('start_year', $application->start_year) }}" class="block w-full border rounded-xl p-3"></label>
            @foreach(['description' => __('وصف المشروع'), 'problem' => __('ما المشكلة التي يحلها؟'), 'target_audience' => __('الفئة المستهدفة')] as $field => $label)<label class="sm:col-span-2">{{ $label }}<textarea name="{{ $field }}" @required(in_array($field, $options['required_fields'])) rows="3" class="block w-full border rounded-xl p-3">{{ old($field, $application->$field) }}</textarea></label>@endforeach
            @foreach(['website', 'demo', 'instagram', 'facebook', 'linkedin', 'twitter', 'tiktok', 'github'] as $field)<label>{{ ucfirst($field) }}<input name="links[{{ $field }}]" type="url" value="{{ old('links.'.$field, $application->links[$field] ?? '') }}" class="block w-full border rounded-xl p-3" dir="ltr"></label>@endforeach
            @foreach(['achievements' => __('الإنجازات الحالية'), 'users' => __('عدد المستخدمين'), 'customers' => __('عدد العملاء'), 'revenue' => __('الإيرادات التقريبية (اختياري)'), 'funding' => __('تمويل سابق'), 'partnerships' => __('شراكات ومسابقات')] as $field => $label)<label>{{ $label }}<input name="traction[{{ $field }}]" value="{{ old('traction.'.$field, $application->traction[$field] ?? '') }}" class="block w-full border rounded-xl p-3"></label>@endforeach
        </div>
        <div data-step="3" x-show="step === 3" class="space-y-4">
            <fieldset class="grid sm:grid-cols-3 gap-3"><legend class="font-bold mb-3">{{ __('أنواع الدعم المطلوبة') }}</legend>@foreach($options['support_types'] as $value)<label><input type="checkbox" name="requested_support[]" value="{{ $value }}" @checked(in_array($value, old('requested_support', $application->requested_support ?? [])))> {{ __($value) }}</label>@endforeach</fieldset>
            @foreach(['why_orbit' => __('كيف يمكن أن تساعدك Orbit؟'), 'desired_outcome' => __('ما أهم هدف تريد تحقيقه؟'), 'success_metric' => __('ما النتيجة التي تعتبرها نجاحاً خلال 3–6 أشهر؟'), 'main_challenge' => __('ما أكبر تحدٍ تواجهه؟')] as $field => $label)<label class="block">{{ $label }}<textarea name="{{ $field }}" @required(in_array($field, $options['required_fields'])) rows="3" class="block w-full border rounded-xl p-3">{{ old($field, $application->$field) }}</textarea></label>@endforeach
            <label class="block">{{ __('كيف عرفت عن Orbit؟') }}<input name="referral_source" value="{{ old('referral_source', $application->referral_source) }}" class="w-full border rounded-xl p-3"></label>
        </div>
        <div data-step="4" x-show="step === 4" class="space-y-4">
            <label class="block">{{ __('مرفقات اختيارية: عرض المشروع، خطة العمل، الصور — 3 ميغا لكل ملف') }}<input name="attachments[]" type="file" multiple accept="{{ implode(',', array_map(fn($ext) => '.'.$ext, $options['upload_extensions'])) }}" class="block mt-3"></label>
            @if($application->exists)<p>{{ __('المرفقات المحفوظة') }}: {{ $application->attachments()->count() }}</p>@endif
            <label class="block"><input type="checkbox" name="showcase_contact_consent" value="1" @checked(old('showcase_contact_consent', $application->showcase_contact_consent))> {{ __('أوافق على التواصل معي للحصول على موافقة نهائية قبل التعريف بمشروعي. هذا لا يمنح موافقة نشر تلقائية.') }}</label>
            <label class="block"><input type="checkbox" name="consent" value="1" required> {{ __('أؤكد صحة المعلومات وأفهم أن تقديم الطلب لا يضمن القبول أو التمويل أو الدعم.') }}</label>
            <label class="block"><input type="checkbox" name="privacy_consent" value="1" required> {{ __('أوافق على استخدام البيانات لمراجعة الطلب والتواصل.') }} <a href="{{ route('guest.privacy-policy') }}" target="_blank" class="text-gold-600 underline">{{ __('سياسة الخصوصية') }}</a></label>
        </div>
        <div class="flex flex-wrap gap-3 justify-between">
            <button type="button" x-show="step > 1" @click="step--" class="border rounded-xl px-5 py-3">{{ __('السابق') }}</button>
            <button type="submit" name="action" value="draft" class="border rounded-xl px-5 py-3">{{ __('حفظ واستكمال لاحقاً') }}</button>
            <button type="button" x-show="step < 4" @click="validateStep()" class="bg-gold-600 text-white rounded-xl px-5 py-3">{{ __('التالي') }}</button>
            <button type="submit" name="action" value="submit" x-show="step === 4" class="bg-gold-600 text-white rounded-xl px-5 py-3">{{ __('إرسال الطلب') }}</button>
        </div>
    </form>
    @endif
</div>
</div>
</div>
@endsection
