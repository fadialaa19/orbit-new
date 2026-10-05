@extends('layouts.staff')

@section('title', __('الرسائل الخاصة'))
@section('breadcrumb', __('الرسائل الخاصة'))

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <h1 class="text-xl font-black text-slate-800">{{ __('الرسائل الخاصة') }}</h1>

    @if($members->isEmpty())
        <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-12 text-center">
            <p class="text-slate-400 font-bold">{{ __('لا يوجد زملاء آخرون بعد') }}</p>
        </div>
    @else
        <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm divide-y divide-slate-50 overflow-hidden">
            @foreach($members as $m)
                <a href="{{ route('staff.messages.show', $m['id']) }}" class="flex items-center gap-4 p-5 hover:bg-slate-50 transition">
                    <div class="relative shrink-0">
                        <div class="w-11 h-11 rounded-2xl bg-gold-100 text-gold-700 flex items-center justify-center text-sm font-black overflow-hidden">
                            @if($m['avatar'])
                                <img src="{{ $m['avatar'] }}" class="w-full h-full object-cover">
                            @else
                                {{ mb_substr($m['name'], 0, 1) }}
                            @endif
                        </div>
                        @if($m['is_online'])
                            <span class="absolute -bottom-0.5 -left-0.5 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-black text-slate-800 text-sm">{{ $m['name'] }}</p>
                        <p class="text-[11px] text-slate-400 font-bold truncate">{{ $m['custom_status'] ?: ($m['job_title'] ?: ($m['is_online'] ? 'متصل الآن' : 'غير متصل')) }}</p>
                    </div>
                    @if($m['unread_count'] > 0)
                        <span class="bg-rose-500 text-white text-[10px] font-black min-w-[20px] h-5 px-1.5 rounded-full flex items-center justify-center shrink-0">{{ $m['unread_count'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
