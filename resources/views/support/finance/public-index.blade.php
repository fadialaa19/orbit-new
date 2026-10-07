@extends('layouts.app')
@section('title', __('الدعم المالي'))
@section('content')
<div class="orbit-ui">
@auth<a href="{{ route('support.funds.portal') }}" class="block max-w-6xl mx-auto px-5 pt-10 text-gold-600">{{ __('My contributions') }}</a>@endauth
<a href="{{ route('support.funds.guest.access') }}" class="block max-w-6xl mx-auto px-5 pt-5 text-gold-600">{{ __('Follow a contribution by email') }}</a>
<div class="max-w-7xl mx-auto py-14 px-5 space-y-8">
    <header class="bg-navy-900 text-white rounded-3xl p-8 sm:p-12 space-y-5"><p class="text-orange-400 font-bold">Orbit</p><h1 class="font-black text-4xl">{{ __('معاً نفتح فرص التعليم') }}</h1><p class="text-slate-300 leading-8">{{ __('ساهم في حملات التعليم وتابع المبالغ المعتمدة وكيف تُخصص للدعم. كل مساهمة تخضع للمراجعة قبل احتسابها.') }}</p></header>
    @if(!$campaigns)<p class="p-8 border rounded-2xl">{{ __('صفحة الدعم المالي غير متاحة حالياً.') }}</p>
    @else
    <nav aria-label="{{ __('Campaign types') }}" class="flex flex-wrap gap-3">@foreach(['' => 'All campaigns', 'orbit' => 'Orbit campaigns', 'student' => 'Student campaigns'] as $type => $label)<a href="{{ route('support.funds.index', $type ? ['type' => $type] : []) }}" class="border rounded-xl px-5 py-3 {{ request('type', '') === $type ? 'bg-gold-600 text-white' : '' }}">{{ __($label) }}</a>@endforeach</nav>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">@forelse($campaigns as $campaign)
        @php($totals = $campaign->totals())
        <a href="{{ route('support.funds.show', $campaign) }}" class="bg-white dark:bg-navy-800 border rounded-3xl overflow-hidden">
            @if($campaign->cover_path)<img class="w-full aspect-video object-cover" alt="" src="{{ \Storage::disk('public')->url($campaign->cover_path) }}">@else<div class="h-36 bg-gradient-to-br from-orange-400 to-slate-900"></div>@endif
            <div class="p-6 space-y-4"><p class="text-xs text-orange-500">{{ $campaign->type === 'student' ? __('حملة طالب') : __('حملة Orbit') }}</p>@if($campaign->icon_path)<img src="{{ \Storage::disk('public')->url($campaign->icon_path) }}" alt="" class="w-12 h-12 object-contain" loading="lazy">@endif<h2 class="font-black text-xl">{{ app()->getLocale() === 'en' ? ($campaign->title_en ?: $campaign->title) : $campaign->title }}</h2><p>{{ \Illuminate\Support\Str::limit(app()->getLocale() === 'en' ? ($campaign->short_description_en ?: $campaign->description_en ?: $campaign->description) : ($campaign->short_description ?: $campaign->description), 120) }}</p>@if($campaign->shows('amounts'))<p dir="ltr">{{ \App\Services\FundMoney::display($totals['raised']) }} / {{ \App\Services\FundMoney::display($campaign->goal_minor) }} {{ $campaign->currency }}</p>@endif @if($campaign->shows('progress'))<progress class="w-full accent-orange-500" value="{{ $totals['raised'] }}" max="{{ $campaign->goal_minor }}"></progress>@endif</div>
        </a>
    @empty<p>{{ __('لا توجد حملات نشطة حالياً.') }}</p>@endforelse</div>
    {{ $campaigns->links() }}
    @endif
</div>
</div>
@endsection
