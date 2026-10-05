@extends('layouts.admin')

@section('title', __('الإدارة المالية'))
@section('breadcrumb', __('الإدارة المالية'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ __(session('success')) }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">{{ __('الإدارة المالية والميزانية') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('نظرة عامة على إيرادات ومصاريف المنصة') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.finance.transactions') }}" class="bg-white border-2 border-slate-100 text-slate-600 px-5 py-2.5 rounded-xl font-black text-xs hover:bg-slate-50 transition-all">{{ __('سجل الحركات') }}</a>
            <a href="{{ route('admin.finance.reports') }}" class="bg-navy-900 text-white px-5 py-2.5 rounded-xl font-black text-xs hover:bg-navy-800 shadow-lg transition-all">{{ __('التقارير المالية') }}</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-emerald-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('إجمالي الإيرادات') }}</p>
            @forelse($revenueByCurrency as $currency => $amount)
                <span class="block text-lg font-black text-emerald-600">{{ number_format($amount, 2) }} ₪</span>
            @empty
                <span class="text-sm font-bold text-slate-300">{{ __('لا توجد بعد') }}</span>
            @endforelse
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-rose-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('إجمالي المصاريف') }}</p>
            @forelse($expenseByCurrency as $currency => $amount)
                <span class="block text-lg font-black text-rose-600">{{ number_format($amount, 2) }} ₪</span>
            @empty
                <span class="text-sm font-bold text-slate-300">{{ __('لا توجد بعد') }}</span>
            @endforelse
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-gold-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('الرصيد الحالي (الصافي)') }}</p>
            @forelse($balanceByCurrency as $currency => $amount)
                <span class="block text-lg font-black {{ $amount >= 0 ? 'text-gold-600' : 'text-rose-600' }}">{{ number_format($amount, 2) }} ₪</span>
            @empty
                <span class="text-sm font-bold text-slate-300">{{ __('لا يوجد') }}</span>
            @endforelse
        </div>
        <div class="bg-white p-5 rounded-[1.5rem] border border-slate-100 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-1 h-full bg-navy-400"></div>
            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">{{ __('ميزانية التسويق والحملات') }}</p>
            @forelse($campaignBudgetByCurrency as $currency => $amount)
                <span class="block text-lg font-black text-navy-700">{{ number_format($amount, 2) }} ₪</span>
            @empty
                <span class="text-sm font-bold text-slate-300">{{ __('لا توجد بعد') }}</span>
            @endforelse
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-emerald-50 border border-emerald-100 rounded-[1.5rem] p-6" x-data="{ open: false }">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-black text-emerald-800">{{ __('تسجيل إيراد جديد') }}</h3>
                <button @click="open = true" class="bg-emerald-600 text-white px-4 py-2 rounded-xl font-black text-xs hover:bg-emerald-700 transition">{{ __('+ إضافة') }}</button>
            </div>
            <p class="text-[11px] text-emerald-700/70 font-bold">{{ __('أرباح إعلانات، اشتراكات، رعايات، عمولات شراكات...') }}</p>

            <div x-show="open" x-cloak class="fixed inset-0 z-[100]">
                <div @click="open = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
                <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
                    <div x-show="open" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col pointer-events-auto">
                        <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                            <h3 class="font-black text-lg text-slate-900">{{ __('تسجيل إيراد جديد') }}</h3>
                            <button @click="open = false" class="p-2 hover:bg-slate-50 rounded-xl transition">✕</button>
                        </div>
                        <form action="{{ route('admin.finance.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                            @csrf
                            <input type="hidden" name="type" value="revenue">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('المبلغ') }}</label>
                                    <input type="number" name="amount" step="0.01" min="0.01" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('العملة') }}</label>
                                    <input type="hidden" name="currency" value="ILS"><div class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black text-slate-700">{{ __('₪ شيكل') }}</div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التصنيف') }}</label>
                                <input type="text" name="category" required list="revenue-categories" placeholder="{{ __('اختر تصنيفاً أو اكتب تصنيفاً حراً') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                <datalist id="revenue-categories">@foreach($revenueCategories as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</datalist>
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التاريخ') }}</label>
                                <input type="date" name="occurred_at" value="{{ now()->toDateString() }}" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                <p class="text-[10px] text-slate-400 mt-1.5">{{ __('رقم الفاتورة (#ORB-fees-...) يُولَّد تلقائياً بعد الحفظ، ما في داعي تدخله يدوياً.') }}</p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('إثبات التحويل/الإيصال (اختياري)') }}</label>
                                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black file:text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ملاحظات (اختياري)') }}</label>
                                <textarea name="notes" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                            </div>
                            <button type="submit" class="w-full bg-emerald-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-emerald-700 shadow-lg transition-all">{{ __('حفظ الإيراد') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-rose-50 border border-rose-100 rounded-[1.5rem] p-6" x-data="{ open: false }">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-black text-rose-800">{{ __('تسجيل مصروف جديد') }}</h3>
                <button @click="open = true" class="bg-rose-600 text-white px-4 py-2 rounded-xl font-black text-xs hover:bg-rose-700 transition">{{ __('+ إضافة') }}</button>
            </div>
            <p class="text-[11px] text-rose-700/70 font-bold">{{ __('حملات إعلانية، رواتب، بنية تحتية، مصاريف إدارية...') }}</p>

            <div x-show="open" x-cloak class="fixed inset-0 z-[100]">
                <div @click="open = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
                <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
                    <div x-show="open" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col pointer-events-auto">
                        <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                            <h3 class="font-black text-lg text-slate-900">{{ __('تسجيل مصروف جديد') }}</h3>
                            <button @click="open = false" class="p-2 hover:bg-slate-50 rounded-xl transition">✕</button>
                        </div>
                        <form action="{{ route('admin.finance.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                            @csrf
                            <input type="hidden" name="type" value="expense">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('المبلغ') }}</label>
                                    <input type="number" name="amount" step="0.01" min="0.01" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('العملة') }}</label>
                                    <input type="hidden" name="currency" value="ILS"><div class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-black text-slate-700">{{ __('₪ شيكل') }}</div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التصنيف') }}</label>
                                <input type="text" name="category" required list="expense-categories" placeholder="{{ __('اختر تصنيفاً أو اكتب تصنيفاً حراً') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                <datalist id="expense-categories">@foreach($expenseCategories as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</datalist>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الجهة/الشخص المستلم') }}</label>
                                    <input type="text" name="recipient" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التاريخ') }}</label>
                                    <input type="date" name="occurred_at" value="{{ now()->toDateString() }}" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('إثبات/فاتورة (اختياري)') }}</label>
                                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black file:text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ملاحظات (اختياري)') }}</label>
                                <textarea name="notes" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                            </div>
                            <button type="submit" class="w-full bg-rose-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-rose-700 shadow-lg transition-all">{{ __('حفظ المصروف') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-800">{{ __('آخر الحركات المالية') }}</h3>
            <a href="{{ route('admin.finance.transactions') }}" class="text-[11px] font-black text-gold-600 hover:text-gold-700">{{ __('عرض السجل الكامل ←') }}</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('النوع') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('التصنيف') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('المبلغ') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('التاريخ') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($recent as $tx)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-4">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg {{ $tx->type === 'revenue' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $tx->type === 'revenue' ? 'إيراد' : 'مصروف' }}</span>
                        </td>
                        <td class="px-6 py-4"><p class="text-xs font-bold text-slate-600">{{ $tx->category_label }}</p></td>
                        <td class="px-6 py-4"><p class="text-xs font-black {{ $tx->type === 'revenue' ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format((float) $tx->amount, 2) }} ₪</p></td>
                        <td class="px-6 py-4"><p class="text-[11px] font-bold text-slate-400">{{ $tx->occurred_at->format('Y-m-d') }}</p></td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-6 py-10 text-center text-slate-400 font-bold">{{ __('لا توجد حركات مالية بعد') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
