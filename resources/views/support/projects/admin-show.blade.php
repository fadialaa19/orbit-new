@extends('layouts.admin')
@section('title', $application->reference)
@section('content')
<div class="orbit-ui" data-admin-project-drafts="{{ auth()->id() }}" data-draft-success="{{ session('success') ? 1 : 0 }}" data-restored-message="{{ __('Your unsaved changes from this browser tab were restored.') }}">
@include('support.projects.supported')
<div class="space-y-6" x-data="{ tab: 'details' }">
    <a href="{{ route('admin.projects.index') }}" class="text-gold-600">{{ __('دعم المشاريع') }}</a>
    <header class="bg-navy-900 text-white rounded-3xl p-8 space-y-3"><p>{{ $application->reference }}</p><h1 class="text-3xl font-black">{{ $application->project_name }}</h1><p>{{ __($application->sector ?? '') }} · {{ __($application->stage ?? '') }} · {{ __('الفريق') }} {{ $application->team_size }}</p><p>{{ implode(' · ', $application->requested_support ?? []) }}</p><p>{{ $application->reviewer?->name }} · {{ __($application->priority) }} · {{ $application->submitted_at?->diffForHumans() }}</p><div class="grid sm:grid-cols-3 gap-3"><p>{{ __('Score') }}: {{ $reviews->avg('total_score') !== null ? round($reviews->avg('total_score'), 1) : '—' }} / 30</p><p>{{ __('Next follow-up') }}: {{ $application->follow_up_at?->format('Y-m-d') ?? '—' }}</p><p>{{ __('Traction summary') }}: {{ implode(' · ', array_filter($application->traction ?? [])) ?: '—' }}</p></div></header>
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    @if($duplicates->isNotEmpty())<p class="bg-amber-50 p-5 rounded-xl">{{ __('طلبات سابقة محتملة لنفس المشروع') }}: @foreach($duplicates as $duplicate)<span>{{ $duplicate->reference }}</span> @endforeach</p>@endif
    <div class="grid lg:grid-cols-3 gap-6">
    <section class="lg:col-span-2 bg-white border rounded-2xl p-6 space-y-5">
        <h2 class="font-black text-xl">{{ __('بيانات المشروع') }}</h2>
        <p>{{ $application->applicant_name }} · {{ $application->email }} · {{ $application->phone }} · {{ $application->country }} · {{ $application->city }}</p>
        @foreach(['description' => __('وصف المشروع'), 'problem' => __('المشكلة'), 'target_audience' => __('الفئة المستهدفة'), 'why_orbit' => __('الدعم المطلوب'), 'desired_outcome' => __('الهدف'), 'success_metric' => __('مقياس النجاح'), 'main_challenge' => __('التحدي')] as $field => $label)<div><h3 class="font-bold">{{ $label }}</h3><p class="whitespace-pre-line">{{ $application->$field }}</p></div>@endforeach
        @foreach($application->traction ?? [] as $key => $value)<p>{{ $key }}: {{ $value }}</p>@endforeach
        @foreach($application->links ?? [] as $key => $value)@if($value)<a class="block text-gold-600 underline" href="{{ $value }}" target="_blank" rel="noopener noreferrer">{{ $key }}</a>@endif @endforeach
        <h3 class="font-bold">{{ __('المرفقات') }}</h3>@foreach($application->attachments as $attachment)<a class="block text-gold-600" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('admin.projects.attachments.download', now()->addMinutes(10), ['application' => $application, 'attachment' => $attachment]) }}">{{ $attachment->original_name }}</a>@endforeach
    </section>
    <aside class="space-y-5">
        @if(auth()->user()->isSuperAdmin() || in_array('project-support', auth()->user()->permissions ?? []))
        <form action="{{ route('admin.projects.update', $application) }}" method="POST" class="bg-white border rounded-2xl p-6 space-y-3">
            @csrf @method('PUT')
            <label>{{ __('الحالة') }}<select name="status" class="w-full border rounded-xl p-3">@foreach($statuses as $status)<option value="{{ $status }}" @selected($application->status === $status)>{{ __(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
            <label>{{ __('الأولوية') }}<select name="priority" class="w-full border rounded-xl p-3">@foreach(\App\Models\SupportModuleSetting::options('projects')['priorities'] as $priority)<option value="{{ $priority }}" @selected($application->priority === $priority)>{{ __($priority) }}</option>@endforeach</select></label>
            <label>{{ __('المراجع') }}<select name="assigned_to" class="w-full border rounded-xl p-3"><option value="">{{ __('غير معيّن') }}</option>@foreach($reviewers as $reviewer)<option value="{{ $reviewer->id }}" @selected($application->assigned_to === $reviewer->id)>{{ $reviewer->name }}</option>@endforeach</select></label>
            <label>{{ __('موعد المتابعة') }}<input type="datetime-local" name="follow_up_at" value="{{ $application->follow_up_at?->format('Y-m-d\TH:i') }}" class="w-full border rounded-xl p-3"></label>
            <label>{{ __('وسوم مفصولة بفواصل') }}<input name="tags_text" value="{{ implode(', ', $application->tags ?? []) }}" class="w-full border rounded-xl p-3"></label>
            <label>{{ __('سبب القرار (داخلي)') }}<textarea name="decision_reason" class="w-full border rounded-xl p-3">{{ $application->decision_reason }}</textarea></label>
            <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
        </form>
        @endif
        <form action="{{ route('admin.projects.reviews.store', $application) }}" method="POST" class="bg-white border rounded-2xl p-6 space-y-3">
            @csrf <h3 class="font-bold">{{ __('تقييم داخلي — من 30') }}</h3>
            @foreach([__('وضوح المشكلة'), __('قوة الفكرة'), __('التقدم الحالي'), __('قابلية التنفيذ'), __('ملاءمة Orbit'), __('الأثر المتوقع')] as $i => $label)<label class="flex items-center justify-between gap-3">{{ $label }}<input name="scores[{{ $i }}]" type="number" min="0" max="5" required class="border rounded-xl p-2 w-20"></label>@endforeach
            <textarea name="note" placeholder="{{ __('ملاحظة التقييم') }}" class="w-full border rounded-xl p-3"></textarea><button class="border rounded-xl p-3">{{ __('حفظ التقييم') }}</button>
            @foreach($reviews as $review)<p>#{{ $review->user_id }} · {{ array_sum(json_decode($review->scores, true)) }}/30 · {{ $review->note }}</p>@endforeach
        </form>
    </aside>
    </div>
    <section class="bg-white border rounded-2xl p-6 space-y-4"><h2 class="font-bold text-xl">{{ __('الملاحظات الداخلية') }}</h2>@foreach($application->notes as $note)<article class="border-b pb-3"><p class="font-bold">{{ $note->author?->name }} · {{ $note->created_at }}</p><p class="whitespace-pre-line">{{ $note->body }}</p></article>@endforeach<form action="{{ route('admin.projects.notes.store', $application) }}" method="POST">@csrf<textarea name="body" rows="3" required class="w-full border rounded-xl p-3"></textarea><button class="bg-gold-600 text-white rounded-xl p-3">{{ __('إضافة ملاحظة') }}</button></form></section>
    <section class="bg-white border rounded-2xl p-6 space-y-4"><h2 class="font-bold text-xl">{{ __('سجل التواصل') }}</h2>@foreach($contacts as $contact)<p>{{ $contact->contacted_at }} · {{ $contact->method }} · {{ $contact->summary }}</p>@endforeach<form action="{{ route('admin.projects.contacts.store', $application) }}" method="POST" class="flex flex-wrap gap-3">@csrf<select name="method" class="border rounded-xl p-3">@foreach(['email', 'whatsapp', 'phone', 'meeting', 'other'] as $method)<option>{{ $method }}</option>@endforeach</select><input name="contacted_at" type="datetime-local" required class="border rounded-xl p-3"><input name="follow_up_at" type="datetime-local" class="border rounded-xl p-3"><textarea name="summary" required placeholder="{{ __('ملخص التواصل') }}" class="border rounded-xl p-3"></textarea><button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button></form></section>
    @include('support.projects.timeline')
@include('support.projects.applicant-messages')
@include('support.projects.delete-form')
</div>
</div>
@endsection
