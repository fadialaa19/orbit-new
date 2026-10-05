@extends('layouts.admin')

@section('title', 'حجوزات: ' . $meet->title)
@section('breadcrumb', __('اللقاءات الإرشادية - الحجوزات'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ __(session('success')) }}
        </div>
    @endif

    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.meets.index') }}" class="text-xs font-black text-slate-400 hover:text-gold-600 transition mb-2 inline-block">{{ __('→ رجوع لكل اللقاءات') }}</a>
            <h1 class="text-2xl font-black text-slate-900">{{ $meet->title }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ $meet->scheduled_at->translatedFormat('j F Y - h:i A') }} · ⚡ {{ $meet->xp_reward }} {{ __('XP للحضور الكامل') }}</p>
        </div>
        <div class="text-left">
            <p class="text-2xl font-black text-gold-600">{{ $reservations->count() }}</p>
            <p class="text-[10px] font-black text-slate-400 uppercase">{{ __('حجز') }}</p>
        </div>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr class="border-b border-slate-100">
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الطالب') }}</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('وقت الحجز') }}</th>
                        <th class="p-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الحضور') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($reservations as $reservation)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="p-5">
                            <p class="font-black text-sm text-slate-800">{{ $reservation->user->name ?? 'طالب محذوف' }}</p>
                            <p class="text-[11px] text-slate-400 font-bold">{{ $reservation->user->email ?? '' }}</p>
                        </td>
                        <td class="p-5 text-xs font-bold text-slate-500">{{ $reservation->created_at->diffForHumans() }}</td>
                        <td class="p-5">
                            <form action="{{ route('admin.meets.reservations.attendance', $reservation) }}" method="POST"
                                  x-data="{ attended: {{ $reservation->attended ? 'true' : 'false' }}, attendedFull: {{ $reservation->attended_full ? 'true' : 'false' }} }"
                                  @change="attended = attended || attendedFull"
                                  class="flex items-center gap-4">
                                @csrf @method('PATCH')
                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="attended" value="1" x-model="attended" :checked="attended" class="w-4 h-4 rounded accent-sky-500">
                                    <span class="text-xs font-bold text-slate-600">{{ __('حضر') }}</span>
                                </label>
                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="attended_full" value="1" x-model="attendedFull" class="w-4 h-4 rounded accent-emerald-500">
                                    <span class="text-xs font-bold text-slate-600">{{ __('حضر للنهاية') }}</span>
                                </label>
                                <button type="submit" class="px-3 py-1.5 bg-navy-900 text-white rounded-lg text-[11px] font-black hover:bg-navy-800 transition">{{ __('حفظ') }}</button>
                                @if($reservation->xp_awarded)
                                    <span class="text-[10px] font-black text-emerald-600">{{ __('⚡ اتمنحت النقاط') }}</span>
                                @endif
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="p-10 text-center text-slate-400 font-bold text-sm">{{ __('لا توجد حجوزات لهذا اللقاء بعد') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
