@extends('layouts.dashboard')

@section('title', __('طلباتي'))

@section('header_search', '')

@section('content')
    {{-- page name: طلباتي / My Applications (dynamic from orders table)
         This file must fetch real data from DB, not placeholders. --}}

    @php
        $applications = auth()->user()->orders()->with('scholarship')->latest()->get();
        $counts = [
            'pending' => $applications->where('status', 'pending')->count(),
            'paid' => $applications->where('status', 'paid')->count(),
            'failed' => $applications->where('status', 'failed')->count(),
        ];
    @endphp

    <div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-8 px-4 md:px-10" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
        <div class="max-w-5xl mx-auto">

            <div class="mb-10 text-right">
                <h1 class="text-3xl font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('تتبع الطلبات') }}</h1>
                <p class="text-slate-400 dark:text-navy-300 font-bold italic">{{ __('راقب حالة طلبات المنح الدراسية الخاصة بك') }}</p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
                @foreach([
                    [__('إجمالي الطلبات'), $applications->count(), '📄', 'text-gold-600'],
                    [__('قيد المراجعة'), $counts['pending'], '🕒', 'text-gold-600'],
                    [__('مقبولة'), $counts['paid'], '✅', 'text-green-600'],
                    [__('مرفوضة'), $counts['failed'], '❌', 'text-red-600'],
                ] as $stat)
                    <div class="bg-white dark:bg-navy-800 p-6 rounded-[2rem] shadow-sm border border-slate-50 dark:border-navy-700 flex flex-col items-center">
                        <span class="text-2xl mb-2">{{ $stat[2] }}</span>
                        <span class="text-2xl font-black {{ $stat[3] }}">{{ $stat[1] }}</span>
                        <span class="text-[10px] font-black text-slate-400 dark:text-navy-300 uppercase tracking-widest">{{ $stat[0] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="space-y-6">
                @forelse($applications as $order)
                    <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 shadow-sm border border-slate-50 dark:border-navy-700">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
                            <div class="text-right">
                                <div class="flex items-center gap-2 mb-1">
                                    <h3 class="text-xl font-black text-slate-800 dark:text-navy-100">{{ $order->scholarship ? $order->scholarship->localized('title_ar') : '—' }}</h3>
                                    @if($order->status === 'pending')
                                        <span class="bg-gold-100 dark:bg-gold-500/15 text-gold-700 dark:text-gold-300 px-3 py-1 rounded-lg text-[10px] font-black italic">{{ __('قيد المراجعة') }}</span>
                                    @elseif($order->status === 'paid')
                                        <span class="bg-green-50 dark:bg-emerald-500/15 text-green-700 dark:text-emerald-300 px-3 py-1 rounded-lg text-[10px] font-black italic">{{ __('مقبولة') }}</span>
                                    @else
                                        <span class="bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 px-3 py-1 rounded-lg text-[10px] font-black italic">{{ __('مرفوضة') }}</span>
                                    @endif
                                </div>

                                <p class="text-slate-400 dark:text-navy-300 font-bold text-xs">{{ __('تم التقديم في') }}: {{ $order->created_at->format('d M Y') }}</p>
                                @unless(config('app.free_mode'))
                                    <p class="text-slate-500 dark:text-navy-300 font-bold text-[10px] mt-1">{{ __('المبلغ') }}: ₪{{ number_format($order->amount, 2) }}</p>
                                @endunless
                            </div>

                            <div class="flex gap-2">
                                <a href="{{ route('dashboard.scholarships.show', $order->scholarship_id) }}" class="bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 text-slate-600 dark:text-navy-300 px-4 py-2 rounded-xl text-xs font-black hover:bg-slate-50 dark:hover:bg-navy-800 transition">
                                    {{ __('عرض المنحة') }}
                                </a>

                                @if($order->status === 'paid')
                                    <a href="{{ route('dashboard.scholarships.show', $order->scholarship_id) }}" class="bg-green-600 text-white px-4 py-2 rounded-xl text-xs font-black shadow-lg shadow-green-100 hover:bg-green-700 transition">
                                        {{ __('استمرار التقديم') }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        @unless(config('app.free_mode'))
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-slate-50 dark:bg-navy-900 rounded-2xl p-4 border border-slate-100 dark:border-navy-700">
                                    <p class="text-[10px] text-slate-400 dark:text-navy-300 font-bold">{{ __('رقم العملية') }}</p>
                                    <p class="text-sm font-black text-slate-700 dark:text-navy-100">{{ $order->transaction_id ?? '—' }}</p>
                                </div>
                                <div class="bg-slate-50 dark:bg-navy-900 rounded-2xl p-4 border border-slate-100 dark:border-navy-700">
                                    <p class="text-[10px] text-slate-400 dark:text-navy-300 font-bold">{{ __('البنك / المحوّل') }}</p>
                                    <p class="text-sm font-black text-slate-700 dark:text-navy-100">{{ $order->bank_name ?? '—' }} • {{ $order->transfer_from ?? '—' }}</p>
                                </div>
                            </div>

                            @if($order->receipt_image)
                                <div class="mt-4">
                                    <a href="{{ \Storage::disk('public')->url($order->receipt_image) }}" target="_blank" class="text-[10px] font-black text-gold-600 hover:underline">{{ __('عرض الإيصال ↗') }}</a>
                                </div>
                            @endif
                        @endunless
                    </div>
                @empty
                    <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-10 shadow-sm border border-slate-50 dark:border-navy-700 text-center">
                        <p class="text-slate-400 dark:text-navy-300 font-bold">{{ __('لا توجد طلبات دفع بعد') }}</p>
                    </div>
                @endforelse
            </div>

        </div>
    </div>
@endsection


