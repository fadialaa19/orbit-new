@extends('layouts.admin')
@section('title', __('Financial governance'))
@section('content')
<div class="orbit-ui">
@include('support.finance.navigation')
<div class="space-y-6">
<header class="flex flex-wrap justify-between gap-3"><h1 class="font-black text-2xl">{{ __('Financial governance') }}</h1><a class="text-gold-600" href="{{ route('admin.funds.index') }}">{{ __('الدعم المالي') }}</a></header>
@include('layouts.partials._flash')
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p class="text-rose-600">{{ $error }}</p>@endforeach</div>@endif
@if($donors)
<section class="space-y-4"><h2 class="font-black text-xl">{{ __('Donors and sponsors') }}</h2><form><input name="q" value="{{ request('q') }}" class="border rounded-xl p-3" placeholder="{{ __('بحث') }}"><button class="border rounded-xl p-3">{{ __('بحث') }}</button></form>
@foreach($donors as $donor)<article class="border rounded-xl p-4"><a href="{{ route('admin.funds.donors.show', $donor) }}" class="text-gold-600">{{ $donor->reference }} · {{ $donor->name }}</a><p>{{ __($donor->type) }} · {{ $donor->country }}</p></article>@endforeach {{ $donors->links() }}
<details class="border rounded-xl p-5"><summary>{{ __('Add donor') }}</summary><form action="{{ route('admin.funds.donors.store') }}" method="POST" class="space-y-3">@csrf @include('support.finance.donor-fields', ['donor' => null])</form></details></section>
@endif
@if($can('finance-campaigns') || $can('finance-student-campaigns'))
<section class="space-y-4"><h2 class="font-black text-xl">{{ __('Campaign updates') }}</h2><form method="POST" action="{{ route('admin.funds.campaigns.updates', $campaigns->first()?->id ?? 0) }}" class="border rounded-xl p-5 space-y-3" onchange="if(event.target.name === 'campaign_choice') this.action = event.target.selectedOptions[0].dataset.url">@csrf
<select name="campaign_choice" class="border rounded-xl p-3">@foreach($campaigns as $campaign)<option data-url="{{ route('admin.funds.campaigns.updates', $campaign) }}">{{ $campaign->title }}</option>@endforeach</select><input name="title" required class="w-full border rounded-xl p-3" placeholder="{{ __('العنوان') }}"><textarea name="body" required class="w-full border rounded-xl p-3" placeholder="{{ __('المحتوى') }}"></textarea><label><input type="checkbox" name="is_public" value="1"> {{ __('ظاهر للعامة') }}</label>@include('support.finance.confirm')<button class="border rounded-xl p-3">{{ __('حفظ') }}</button></form>
@foreach($updates as $update)<article class="border rounded-xl p-4">{{ $update->title }} · #{{ $update->campaign_id }}<p class="whitespace-pre-line">{{ $update->body }}</p></article>@endforeach {{ $updates->links() }}</section>
@endif
@if($partners)
<section class="space-y-4"><h2 class="font-black text-xl">{{ __('Partners') }}</h2>@foreach($partners as $partner)<article class="border rounded-xl p-4">{{ $partner->public_name }} · #{{ $partner->campaign_id }} · {{ $partner->is_public ? __('ظاهر للعامة') : __('internal') }}</article>@endforeach {{ $partners->links() }}
<p>{{ __('Manage a campaign partner from the donor details page.') }}</p></section>
@endif
@if($audit)
<section class="space-y-4"><h2 class="font-black text-xl">{{ __('Audit log') }}</h2>@if($can('finance-reports'))<form action="{{ route('admin.funds.audit.export') }}" class="flex flex-wrap gap-3"><input name="from" type="date" class="border rounded-xl p-3"><input name="to" type="date" class="border rounded-xl p-3"><button name="format" value="csv" class="border rounded-xl p-3">CSV</button><button name="format" value="xlsx" class="border rounded-xl p-3">Excel</button></form>@endif
<div class="overflow-x-auto"><table class="w-full">@foreach($audit as $event)<tr class="border-b"><td class="p-3">{{ $event->id }}</td><td class="p-3">{{ $event->action }}</td><td class="p-3">{{ $event->entity_type }} #{{ $event->entity_id }}</td><td class="p-3">#{{ $event->user_id }} · {{ $event->actor_role }}</td><td class="p-3">{{ $event->reason }}</td><td class="p-3"><bdi>{{ $event->created_at }}</bdi></td><td class="p-3"><details><summary>{{ __('Details') }}</summary><pre class="whitespace-pre-wrap">{{ $event->before }}
{{ $event->after }}</pre></details></td></tr>@endforeach</table></div>{{ $audit->links() }}</section>
@endif
</div>
</div>
@endsection
