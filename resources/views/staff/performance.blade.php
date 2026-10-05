@extends('layouts.staff')

@section('title', __('لوحة الأداء'))
@section('breadcrumb', __('لوحة الأداء'))

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <h1 class="text-xl font-black text-slate-800">{{ __('لوحة أداء الموظفين') }}</h1>
    <p class="text-xs text-slate-400 font-bold -mt-4">{{ __('الترتيب مبني على: +10 لكل مهمة اعتُمدت بالوقت، -5 لكل مهمة اعتُمدت متأخرة، -3 لكل مهمة متأخرة حالياً') }}</p>

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">#</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الموظف') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('إجمالي المهام') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('مُنجزة بالوقت') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('مُنجزة متأخرة') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('متأخرة حالياً') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('متوسط وقت الإنجاز') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('النقاط') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($members as $i => $row)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-5">
                            <span class="text-xs font-black {{ $i === 0 ? 'text-gold-600' : 'text-slate-400' }}">{{ $i === 0 ? '🏆' : $i + 1 }}</span>
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-gold-100 text-gold-700 flex items-center justify-center text-xs font-black overflow-hidden shrink-0">
                                    @if($row['member']->avatar)
                                        <img src="{{ $row['member']->avatar }}" class="w-full h-full object-cover">
                                    @else
                                        {{ mb_substr($row['member']->name, 0, 1) }}
                                    @endif
                                </div>
                                <div>
                                    <p class="text-xs font-black text-slate-800">{{ $row['member']->name }}</p>
                                    <p class="text-[10px] text-slate-400 font-bold">{{ $row['member']->job_title ?: $row['member']->staff_role }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-5"><p class="text-xs font-bold text-slate-600">{{ $row['total'] }}</p></td>
                        <td class="px-6 py-5"><span class="text-[10px] font-black px-2 py-1 rounded-lg bg-emerald-100 text-emerald-700">{{ $row['on_time'] }}</span></td>
                        <td class="px-6 py-5"><span class="text-[10px] font-black px-2 py-1 rounded-lg bg-amber-100 text-amber-700">{{ $row['late_approved'] }}</span></td>
                        <td class="px-6 py-5"><span class="text-[10px] font-black px-2 py-1 rounded-lg bg-rose-100 text-rose-700">{{ $row['currently_late'] }}</span></td>
                        <td class="px-6 py-5"><p class="text-[11px] font-bold text-slate-500">{{ $row['avg_turnaround_hours'] !== null ? $row['avg_turnaround_hours'] . ' ساعة' : '—' }}</p></td>
                        <td class="px-6 py-5"><span class="text-sm font-black {{ $row['score'] >= 0 ? 'text-slate-800' : 'text-rose-600' }}">{{ $row['score'] }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-6 py-10 text-center text-slate-400 font-bold">{{ __('لا يوجد موظفون بعد') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
