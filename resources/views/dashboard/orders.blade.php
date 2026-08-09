@extends('layouts.dashboard')

@section('title', __('طلبات الدفع'))

@section('header_search', '')

@section('content')
<div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-8 px-4 md:px-10" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
    <div class="max-w-6xl mx-auto">

        <div class="flex items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-black text-slate-800 dark:text-navy-100">{{ __('طلبات الدفع') }}</h1>
                <p class="text-slate-400 dark:text-navy-300 text-sm font-bold">{{ __('تتبع حالة طلبات التقديم عن طريقنا') }}</p>
            </div>
        </div>

        <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] shadow-sm border border-slate-50 dark:border-navy-700 overflow-hidden">
            <div class="p-6 bg-slate-50/50 dark:bg-navy-900/50 border-b border-slate-100 dark:border-navy-700 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="px-4 py-2 rounded-full bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-xs font-black">{{ __('قيد المراجعة') }}</span>
                    <span class="text-xs font-bold text-slate-500 dark:text-navy-300">{{ $ordersByStatus['pending']->count() }} {{ __('طلب') }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-4 py-2 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-xs font-black">{{ __('مدفوع') }}</span>
                    <span class="text-xs font-bold text-slate-500 dark:text-navy-300">{{ $ordersByStatus['paid']->count() }} {{ __('طلب') }}</span>
                </div>
            </div>

            <div class="p-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    @foreach(['pending' => __('قيد المراجعة'), 'paid' => __('مدفوع'), 'failed' => __('مرجوع/فشل')] as $key => $label)
                        @php($list = $ordersByStatus[$key] ?? collect())
                        <div class="border border-slate-100 dark:border-navy-700 rounded-[1.5rem] p-4 bg-white dark:bg-navy-800">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-sm font-black text-slate-800 dark:text-navy-100">{{ $label }}</span>
                                <span class="text-xs font-bold text-slate-400 dark:text-navy-300">{{ $list->count() }}</span>
                            </div>

                            @if($list->isEmpty())
                                <p class="text-slate-400 dark:text-navy-300 text-sm font-bold">{{ __('لا يوجد') }}</p>
                            @else
                                <div class="space-y-3">
                                    @foreach($list as $order)
                                        <div class="p-3 rounded-2xl bg-slate-50/60 dark:bg-navy-900/60 border border-slate-100 dark:border-navy-700">
                                            <p class="text-xs font-black text-gold-600">
                                                {{ $order->scholarship ? $order->scholarship->localized('title_ar') : '—' }}
                                            </p>
                                            <p class="text-[11px] font-bold text-slate-600 dark:text-navy-300">{{ __('قيمة') }}: ₪{{ number_format($order->amount, 2) }}</p>
                                            <p class="text-[10px] font-bold text-slate-400 dark:text-navy-300">{{ $order->created_at->format('Y-m-d') }}</p>

                                            @if($order->receipt_image)
                                                <a href="{{ \Storage::disk('public')->url($order->receipt_image) }}" target="_blank" class="text-[10px] font-black text-gold-600 hover:underline mt-2 inline-block">{{ __('عرض الإيصال ↗') }}</a>
                                            @endif

                                            @if($order->status === 'paid')
                                                <a href="{{ route('dashboard.scholarships.show', $order->scholarship_id) }}" class="text-[10px] font-black text-emerald-700 hover:underline mt-2 inline-block">{{ __('العودة للمنحة') }}</a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

