@extends('layouts.admin')
@section('title', __('دعم المشاريع'))
@section('breadcrumb', __('دعم المشاريع'))
@section('content')
<div class="orbit-ui" data-admin-project-drafts="{{ auth()->id() }}" data-draft-success="{{ session('success') ? 1 : 0 }}" data-restored-message="{{ __('Your unsaved changes from this browser tab were restored.') }}">
<div class="space-y-6" x-data="{view: 'table', selected: []}">
    <x-orbit-page-header :title="__('دعم المشاريع')" />
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">@foreach($stats as $status => $total)<article class="bg-white border rounded-2xl p-5"><p>{{ __(str_replace('_', ' ', $status)) }}</p><strong class="text-2xl">{{ $total }}</strong></article>@endforeach</div>
    <section class="bg-white border rounded-2xl p-5 space-y-3"><h2 class="font-bold">{{ __('Project impact') }}</h2><div class="grid grid-cols-2 sm:grid-cols-4 gap-3">@foreach(['supported'=>'Supported projects', 'completed'=>'Completed support plans', 'activities'=>'Support activities', 'milestones'=>'Completed milestones'] as $key=>$label)<article><p>{{ __($label) }}</p><strong class="text-2xl">{{ $impactStats[$key] }}</strong></article>@endforeach</div></section>
    <form method="GET" class="orbit-toolbar flex flex-wrap gap-3 bg-white p-5 rounded-2xl border">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('بحث بالاسم أو رقم الطلب أو البريد') }}" class="border rounded-xl p-3">
        <select name="status" class="border rounded-xl p-3"><option value="">{{ __('الطلبات النشطة') }}</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ __(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
        <select name="sector" class="border rounded-xl p-3"><option value="">{{ __('كل المجالات') }}</option>@foreach($options['sectors'] as $value)<option value="{{ $value }}" @selected(request('sector') === $value)>{{ __($value) }}</option>@endforeach</select>
        <label><input type="checkbox" name="follow_up" value="1" @checked(request('follow_up'))> {{ __('متابعات مستحقة') }}</label>
        <select name="sort" class="border rounded-xl p-3">@foreach(['newest'=>'Newest', 'oldest'=>'Oldest', 'updated'=>'Last updated', 'priority'=>'Priority', 'follow_up'=>'Follow-up date', 'score'=>'Score'] as $sort=>$label)<option value="{{ $sort }}" @selected(request('sort', 'newest') === $sort)>{{ __($label) }}</option>@endforeach</select>
        @include('support.projects.extended-filters')
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('بحث') }}</button>
        @if(auth()->user()->isSuperAdmin() || in_array('project-export', auth()->user()->permissions ?? []))<a href="{{ route('admin.projects.export', request()->query()) }}" class="border rounded-xl p-3">{{ __('تصدير CSV') }}</a><a href="{{ route('admin.projects.export', array_merge(request()->query(), ['format'=>'xlsx'])) }}" class="border rounded-xl p-3">Excel</a>@endif
    </form>
    @include('support.projects.impact-dashboard')
    @include('support.projects.management-tools')
    <div class="flex gap-3"><button @click="view = 'table'" class="border rounded-xl p-3">{{ __('Table') }}</button><button @click="view = 'kanban'" class="border rounded-xl p-3">Kanban</button></div>
    @include('support.projects.kanban')
    @include('support.projects.application-table')
    {{ $applications->links() }}
    @if(auth()->user()->isSuperAdmin())
    <section class="bg-white border rounded-2xl p-6 space-y-3"><h2 class="font-black text-xl">{{ __('Application rounds') }}</h2>@foreach($rounds as $round)@include('support.projects.round-fields')@endforeach<form action="{{ route('admin.projects.rounds.store') }}" method="POST" class="flex flex-wrap gap-3">@csrf<input name="slug" placeholder="{{ __('Round URL identifier') }}" pattern="[a-z0-9-]+" maxlength="100" class="border rounded-xl p-3"><textarea name="description" maxlength="5000" placeholder="{{ __('Round description') }}" class="border rounded-xl p-3"></textarea><input name="name" required placeholder="{{ __('Name') }}" class="border rounded-xl p-3"><input name="opens_at" type="datetime-local" class="border rounded-xl p-3"><input name="closes_at" type="datetime-local" class="border rounded-xl p-3"><label><input name="is_active" type="checkbox" value="1" checked> {{ __('مفعل') }}</label><button class="border rounded-xl p-3">{{ __('حفظ') }}</button></form></section>
    <form action="{{ route('admin.projects.settings') }}" method="POST" class="bg-white border rounded-2xl p-6 space-y-4">
        @csrf <h2 class="font-black text-xl">{{ __('إعدادات استقبال المشاريع') }}</h2>
        <label><input name="enabled" type="checkbox" @checked($options['enabled'])> {{ __('إظهار الصفحة بالموقع') }}</label>
        <label><input name="applications_open" type="checkbox" @checked($options['applications_open'])> {{ __('فتح استقبال الطلبات') }}</label>
        <label class="block"><input name="notification_email" type="checkbox" value="1" @checked($options['notification_email'] ?? true)> {{ __('Send workflow notifications by email using the configured mail service') }}</label>
        <label class="block">{{ __('رسالة الإغلاق') }}<textarea name="closed_message" class="w-full border rounded-xl p-3" required>{{ $options['closed_message'] }}</textarea></label>
        <div class="grid sm:grid-cols-2 gap-4">@foreach(['opens_at' => __('فتح تلقائي'), 'closes_at' => __('إغلاق تلقائي')] as $key => $label)<label>{{ $label }}<input name="{{ $key }}" type="datetime-local" value="{{ $options[$key] ? \Carbon\Carbon::parse($options[$key])->format('Y-m-d\TH:i') : '' }}" class="block border rounded-xl p-3"></label>@endforeach</div>
        <div class="grid sm:grid-cols-3 gap-4">@foreach(['sectors' => __('المجالات'), 'stages' => __('المراحل'), 'support_types' => __('أنواع الدعم')] as $key => $label)<label>{{ $label }}<textarea name="{{ $key }}_text" rows="6" class="block w-full border rounded-xl p-3" required>{{ implode("\n", $options[$key]) }}</textarea></label>@endforeach</div>
        @include('support.projects.email-fields')
        @include('support.projects.configuration-fields')
        <label>{{ __('تحذير بعد أيام') }}<input name="warning_days" type="number" min="1" value="{{ $options['warning_days'] }}" class="border rounded-xl p-3"></label>
        <label>{{ __('متأخر بعد أيام') }}<input name="overdue_days" type="number" min="1" value="{{ $options['overdue_days'] }}" class="border rounded-xl p-3"></label>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
    </form>
    @endif
    @if(auth()->user()->isSuperAdmin()) @include('support.projects.automations') @include('support.projects.integrations') @include('support.projects.configuration-audit') @endif
</div>
</div>
@endsection
