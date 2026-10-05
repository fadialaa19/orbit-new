@extends('layouts.admin')

@section('title', __('التقارير المالية'))
@section('breadcrumb', __('الإدارة المالية - التقارير'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">{{ __('التقارير المالية') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('من') }} {{ $from }} {{ __('إلى') }} {{ $to }}</p>
        </div>
        <a href="{{ route('admin.finance.index') }}" class="bg-white border-2 border-slate-100 text-slate-600 px-5 py-2.5 rounded-xl font-black text-xs hover:bg-slate-50 transition-all">{{ __('← نظرة عامة') }}</a>
    </div>

    <form method="GET" class="bg-white rounded-[1.5rem] border border-slate-100 shadow-sm p-4 flex flex-wrap items-center gap-3">
        <select name="period" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="daily" {{ request('period') === 'daily' ? 'selected' : '' }}>{{ __('اليوم') }}</option>
            <option value="monthly" {{ request('period', 'monthly') === 'monthly' ? 'selected' : '' }}>{{ __('هذا الشهر') }}</option>
            <option value="quarterly" {{ request('period') === 'quarterly' ? 'selected' : '' }}>{{ __('آخر 3 أشهر') }}</option>
            <option value="yearly" {{ request('period') === 'yearly' ? 'selected' : '' }}>{{ __('آخر سنة') }}</option>
            <option value="custom" {{ request('period') === 'custom' ? 'selected' : '' }}>{{ __('فترة مخصصة') }}</option>
        </select>
        <input type="date" name="from" value="{{ request('from') }}" placeholder="{{ __('من') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
        <input type="date" name="to" value="{{ request('to') }}" placeholder="{{ __('إلى') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
        <select name="report_type" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="full" {{ request('report_type', 'full') === 'full' ? 'selected' : '' }}>{{ __('كشف كامل (إيرادات + مصاريف)') }}</option>
            <option value="revenue" {{ request('report_type') === 'revenue' ? 'selected' : '' }}>{{ __('إيرادات فقط') }}</option>
            <option value="expense" {{ request('report_type') === 'expense' ? 'selected' : '' }}>{{ __('مصاريف فقط') }}</option>
        </select>
        <select name="category" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">{{ __('كل التصنيفات') }}</option>
            <optgroup label="إيرادات">
                @foreach($revenueCategories as $key => $label)
                    <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </optgroup>
            <optgroup label="مصاريف">
                @foreach($expenseCategories as $key => $label)
                    <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </optgroup>
        </select>
        <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white rounded-xl px-5 py-2.5 text-xs font-black transition-all">{{ __('تطبيق') }}</button>
        <a href="{{ route('admin.finance.reports.export', request()->query()) }}" class="bg-gold-600 hover:bg-gold-700 text-white rounded-xl px-5 py-2.5 text-xs font-black transition-all">{{ __('⬇ تصدير CSV') }}</a>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-emerald-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('إجمالي الإيرادات في الفترة') }}</p>
            @forelse($revenueByCurrency as $currency => $amount)
                <span class="block text-lg font-black text-emerald-600">{{ number_format($amount, 2) }} ₪</span>
            @empty
                <span class="text-sm font-bold text-slate-300">{{ __('لا توجد') }}</span>
            @endforelse
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-rose-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('إجمالي المصاريف في الفترة') }}</p>
            @forelse($expenseByCurrency as $currency => $amount)
                <span class="block text-lg font-black text-rose-600">{{ number_format($amount, 2) }} ₪</span>
            @empty
                <span class="text-sm font-bold text-slate-300">{{ __('لا توجد') }}</span>
            @endforelse
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-gold-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('صافي الربح في الفترة') }}</p>
            @forelse($netProfitByCurrency as $currency => $amount)
                <span class="block text-lg font-black {{ $amount >= 0 ? 'text-gold-600' : 'text-rose-600' }}">{{ number_format($amount, 2) }} ₪</span>
            @empty
                <span class="text-sm font-bold text-slate-300">{{ __('لا يوجد') }}</span>
            @endforelse
        </div>
    </div>

    {{-- حاسبة تقسيم الأرباح --}}
    <div class="bg-navy-50 border border-navy-100 rounded-[1.5rem] p-6">
        <h3 class="font-black text-navy-900 mb-1">{{ __('🧮 حاسبة تقسيم الأرباح') }}</h3>
        <p class="text-[11px] text-navy-600/70 font-bold mb-4">{{ __('تحسب تلقائياً حصة كل طرف من صافي الربح للفترة المحددة أعلاه، حسب نسبة التقسيم المتفق عليها') }}</p>
        <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
            @foreach(request()->except('split_percent') as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <div>
                <label class="block text-[10px] font-black text-navy-500 uppercase tracking-widest mb-1.5">{{ __('نسبة حصة المطوّر (%)') }}</label>
                <input type="number" name="split_percent" value="{{ $splitPercent }}" min="0" max="100" step="1" class="w-32 bg-white border-2 border-navy-100 rounded-xl px-4 py-2.5 text-sm font-black focus:border-gold-500 outline-none transition">
            </div>
            <button type="submit" class="bg-navy-900 text-white px-5 py-2.5 rounded-xl font-black text-xs hover:bg-navy-800 transition-all">{{ __('احسب') }}</button>
        </form>
        @php
            $hasPositiveProfit = $netProfitByCurrency->contains(fn ($amount) => $amount > 0);
        @endphp
        @if($hasPositiveProfit)
            {{-- كل عملة إلها حصة تقسيم منفصلة - ما في سعر صرف بالنظام لتحويلهم لبعض --}}
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white rounded-xl p-4 border border-navy-100">
                    <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('حصة المطوّر (') }}{{ $splitPercent }}%)</p>
                    @foreach($developerShareByCurrency as $currency => $amount)
                        @if($amount > 0)
                            <span class="block text-base font-black text-navy-800">{{ number_format($amount, 2) }} ₪</span>
                        @endif
                    @endforeach
                </div>
                <div class="bg-white rounded-xl p-4 border border-navy-100">
                    <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('حصة الشريك (') }}{{ 100 - $splitPercent }}%)</p>
                    @foreach($partnerShareByCurrency as $currency => $amount)
                        @if($amount > 0)
                            <span class="block text-base font-black text-navy-800">{{ number_format($amount, 2) }} ₪</span>
                        @endif
                    @endforeach
                </div>
            </div>
        @else
            <p class="text-xs font-bold text-rose-500 bg-white rounded-xl p-4 border border-rose-100">{{ __('لا يوجد صافي ربح موجب بأي عملة لهذه الفترة لتقسيمه (المصاريف تساوي أو تتجاوز الإيرادات).') }}</p>
        @endif
    </div>

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-50">
            <h3 class="text-sm font-black text-slate-800">{{ __('تفاصيل الحركات (') }}{{ $transactions->count() }})</h3>
        </div>
        <div class="overflow-x-auto max-h-[500px]">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50 sticky top-0">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('النوع') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('التصنيف') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('المبلغ') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($transactions as $tx)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-4">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg {{ $tx->type === 'revenue' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $tx->type === 'revenue' ? 'إيراد' : 'مصروف' }}</span>
                        </td>
                        <td class="px-6 py-4"><p class="text-xs font-bold text-slate-600">{{ $tx->category_label }}</p></td>
                        <td class="px-6 py-4"><p class="text-xs font-black {{ $tx->type === 'revenue' ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format((float) $tx->amount, 2) }} ₪</p></td>
                        <td class="px-6 py-4"><p class="text-[11px] font-bold text-slate-400">{{ $tx->occurred_at->format('Y-m-d') }}</p></td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-6 py-10 text-center text-slate-400 font-bold">{{ __('لا توجد حركات في هذه الفترة') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
