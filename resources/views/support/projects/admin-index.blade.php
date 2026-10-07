@extends('layouts.admin')
@section('title', __('دعم المشاريع'))
@section('breadcrumb', __('دعم المشاريع'))
@section('content')
<div class="orbit-ui">
<div class="space-y-6" x-data="{view: 'table'}">
    <x-orbit-page-header :title="__('دعم المشاريع')" />
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">@foreach($stats as $status => $total)<article class="bg-white border rounded-2xl p-5"><p>{{ __(str_replace('_', ' ', $status)) }}</p><strong class="text-2xl">{{ $total }}</strong></article>@endforeach</div>
    <section class="bg-white border rounded-2xl p-5 space-y-3"><h2 class="font-bold">{{ __('Project impact') }}</h2><div class="grid grid-cols-2 sm:grid-cols-4 gap-3">@foreach(['supported'=>'Supported projects', 'completed'=>'Completed support plans', 'activities'=>'Support activities', 'milestones'=>'Completed milestones'] as $key=>$label)<article><p>{{ __($label) }}</p><strong class="text-2xl">{{ $impactStats[$key] }}</strong></article>@endforeach</div></section>
    <form method="GET" class="orbit-toolbar flex flex-wrap gap-3 bg-white p-5 rounded-2xl border">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('بحث بالاسم أو رقم الطلب أو البريد') }}" class="border rounded-xl p-3">
        <select name="status" class="border rounded-xl p-3"><option value="">{{ __('الطلبات النشطة') }}</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ __(str_replace('_', ' ', $status)) }}</option>@endforeach</select>
        <select name="sector" class="border rounded-xl p-3"><option value="">{{ __('كل المجالات') }}</option>@foreach($options['sectors'] as $value)<option @selected(request('sector') === $value)>{{ $value }}</option>@endforeach</select>
        <label><input type="checkbox" name="follow_up" value="1" @checked(request('follow_up'))> {{ __('متابعات مستحقة') }}</label>
        <select name="sort" class="border rounded-xl p-3">@foreach(['newest'=>'Newest', 'oldest'=>'Oldest', 'updated'=>'Last updated', 'priority'=>'Priority', 'follow_up'=>'Follow-up date', 'score'=>'Score'] as $sort=>$label)<option value="{{ $sort }}" @selected(request('sort', 'newest') === $sort)>{{ __($label) }}</option>@endforeach</select>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('بحث') }}</button>
        @if(auth()->user()->isSuperAdmin() || in_array('project-export', auth()->user()->permissions ?? []))<a href="{{ route('admin.projects.export', request()->query()) }}" class="border rounded-xl p-3">{{ __('تصدير CSV') }}</a><a href="{{ route('admin.projects.export', array_merge(request()->query(), ['format'=>'xlsx'])) }}" class="border rounded-xl p-3">Excel</a>@endif
    </form>
    <div class="flex gap-3"><button @click="view = 'table'" class="border rounded-xl p-3">{{ __('Table') }}</button><button @click="view = 'kanban'" class="border rounded-xl p-3">Kanban</button></div>
    <div x-show="view === 'kanban'" x-cloak class="flex gap-4 overflow-x-auto pb-4">@foreach($statuses as $column)<section class="min-w-64 w-64 bg-slate-50 border rounded-2xl p-4 space-y-3"><h2 class="font-bold">{{ __(str_replace('_', ' ', $column)) }}</h2>@foreach($applications->where('status', $column) as $card)<a href="{{ route('admin.projects.show', $card) }}" class="block bg-white border rounded-xl p-4 space-y-2"><h3 class="font-bold">{{ $card->project_name }}</h3><p class="text-xs">{{ $card->reference }}</p><p>{{ $card->reviewer?->name }}</p><p class="text-xs {{ $card->submitted_at?->diffInDays(now()) >= $options['overdue_days'] ? 'text-rose-600' : ($card->submitted_at?->diffInDays(now()) >= $options['warning_days'] ? 'text-amber-600' : 'text-slate-500') }}">{{ $card->submitted_at?->diffForHumans() }}</p></a>@endforeach</section>@endforeach</div>
    <div x-show="view === 'table'" class="overflow-x-auto bg-white border rounded-2xl"><table class="w-full text-start"><thead><tr>@foreach([__('رقم الطلب'), __('المشروع'), __('صاحب المشروع'), __('الحالة'), __('المراجع'), __('المتابعة')] as $label)<th class="p-4 text-start">{{ $label }}</th>@endforeach</tr></thead><tbody>
    @forelse($applications as $application)<tr class="border-t"><td class="p-4"><a class="text-gold-600" href="{{ route('admin.projects.show', $application) }}">{{ $application->reference }}</a></td><td class="p-4">{{ $application->project_name }}<p class="text-xs text-slate-500">{{ $application->sector }} · {{ $application->stage }}</p></td><td class="p-4">{{ $application->applicant_name }}</td><td class="p-4">{{ __(str_replace('_', ' ', $application->status)) }}<p>{{ $application->priority }}</p></td><td class="p-4">{{ $application->reviewer?->name }}</td><td class="p-4 {{ $application->follow_up_at?->isPast() ? 'text-rose-600' : '' }}">{{ $application->follow_up_at?->format('Y-m-d') }}<p class="text-xs {{ $application->submitted_at?->diffInDays(now()) >= $options['overdue_days'] ? 'text-rose-600' : 'text-slate-500' }}">{{ $application->submitted_at?->diffForHumans() }}</p></td></tr>
    @empty<tr><td colspan="6" class="p-10 text-center">{{ __('لا توجد طلبات') }}</td></tr>@endforelse
    </tbody></table></div>
    {{ $applications->links() }}
    @if(auth()->user()->isSuperAdmin())
    <section class="bg-white border rounded-2xl p-6 space-y-3"><h2 class="font-black text-xl">{{ __('Application rounds') }}</h2>@foreach($rounds as $round)@include('support.projects.round-fields')@endforeach<form action="{{ route('admin.projects.rounds.store') }}" method="POST" class="flex flex-wrap gap-3">@csrf<input name="name" required placeholder="{{ __('Name') }}" class="border rounded-xl p-3"><input name="opens_at" type="datetime-local" class="border rounded-xl p-3"><input name="closes_at" type="datetime-local" class="border rounded-xl p-3"><label><input name="is_active" type="checkbox" value="1" checked> {{ __('مفعل') }}</label><button class="border rounded-xl p-3">{{ __('حفظ') }}</button></form></section>
    <form action="{{ route('admin.projects.settings') }}" method="POST" class="bg-white border rounded-2xl p-6 space-y-4">
        @csrf <h2 class="font-black text-xl">{{ __('إعدادات استقبال المشاريع') }}</h2>
        <label><input name="enabled" type="checkbox" @checked($options['enabled'])> {{ __('إظهار الصفحة بالموقع') }}</label>
        <label><input name="applications_open" type="checkbox" @checked($options['applications_open'])> {{ __('فتح استقبال الطلبات') }}</label>
        <label class="block"><input name="notification_email" type="checkbox" value="1" @checked($options['notification_email'] ?? true)> {{ __('Send workflow notifications by email using the configured mail service') }}</label>
        <label class="block">{{ __('رسالة الإغلاق') }}<textarea name="closed_message" class="w-full border rounded-xl p-3" required>{{ $options['closed_message'] }}</textarea></label>
        <div class="grid sm:grid-cols-2 gap-4">@foreach(['opens_at' => __('فتح تلقائي'), 'closes_at' => __('إغلاق تلقائي')] as $key => $label)<label>{{ $label }}<input name="{{ $key }}" type="datetime-local" value="{{ $options[$key] ? \Carbon\Carbon::parse($options[$key])->format('Y-m-d\TH:i') : '' }}" class="block border rounded-xl p-3"></label>@endforeach</div>
        <div class="grid sm:grid-cols-3 gap-4">@foreach(['sectors' => __('المجالات'), 'stages' => __('المراحل'), 'support_types' => __('أنواع الدعم')] as $key => $label)<label>{{ $label }}<textarea name="{{ $key }}_text" rows="6" class="block w-full border rounded-xl p-3" required>{{ implode("\n", $options[$key]) }}</textarea></label>@endforeach</div>
        @include('support.projects.email-fields')
        <label>{{ __('تحذير بعد أيام') }}<input name="warning_days" type="number" min="1" value="{{ $options['warning_days'] }}" class="border rounded-xl p-3"></label>
        <label>{{ __('متأخر بعد أيام') }}<input name="overdue_days" type="number" min="1" value="{{ $options['overdue_days'] }}" class="border rounded-xl p-3"></label>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
    </form>
    @endif
</div>
</div>
@endsection
