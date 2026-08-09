@extends('layouts.admin')

@section('title', 'سجل الحركات المالية')
@section('breadcrumb', 'الإدارة المالية - السجل')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{
    editModal: false,
    current: {},
    openEdit(tx) {
        this.current = { ...tx };
        this.editModal = true;
    },
}">
    <style>[x-cloak] { display: none !important; }</style>

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">سجل الحركات المالية</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">كل الإيرادات والمصاريف المسجّلة</p>
        </div>
        <a href="{{ route('admin.finance.index') }}" class="bg-white border-2 border-slate-100 text-slate-600 px-5 py-2.5 rounded-xl font-black text-xs hover:bg-slate-50 transition-all">← نظرة عامة</a>
    </div>

    <form method="GET" class="bg-white rounded-[1.5rem] border border-slate-100 shadow-sm p-4 flex flex-wrap items-center gap-3">
        <select name="type" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">كل الأنواع</option>
            <option value="revenue" {{ request('type') === 'revenue' ? 'selected' : '' }}>إيرادات فقط</option>
            <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>مصاريف فقط</option>
        </select>
        <select name="category" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">كل التصنيفات</option>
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
        <select name="currency" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">كل العملات</option>
            @foreach($currencies as $c)
                <option value="{{ $c }}" {{ request('currency') === $c ? 'selected' : '' }}>{{ $c }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
        <input type="date" name="to" value="{{ request('to') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
        <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white rounded-xl px-5 py-2.5 text-xs font-black transition-all">تصفية</button>
        @if(request()->hasAny(['type', 'category', 'currency', 'from', 'to']))
            <a href="{{ route('admin.finance.transactions') }}" class="text-[11px] font-bold text-slate-400 hover:text-slate-600">إلغاء التصفية</a>
        @endif
    </form>

    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">النوع</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">التصنيف</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">المبلغ</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">المرجع/الجهة</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">التاريخ</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">سجّلها</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($transactions as $tx)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-4">
                            <span class="text-[10px] font-black px-2 py-1 rounded-lg {{ $tx->type === 'revenue' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $tx->type === 'revenue' ? 'إيراد' : 'مصروف' }}</span>
                        </td>
                        <td class="px-6 py-4"><p class="text-xs font-bold text-slate-600">{{ $tx->category_label }}</p></td>
                        <td class="px-6 py-4"><p class="text-xs font-black {{ $tx->type === 'revenue' ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format((float) $tx->amount, 2) }} {{ $tx->currency }}</p></td>
                        <td class="px-6 py-4">
                            <p class="text-[11px] font-bold text-slate-500">{{ $tx->reference_number ?: $tx->recipient ?: '—' }}</p>
                            @if($tx->attachment_url)
                                <a href="{{ $tx->attachment_url }}" target="_blank" class="text-[10px] font-black text-gold-600 hover:text-gold-700">📎 عرض الإثبات</a>
                            @endif
                        </td>
                        <td class="px-6 py-4"><p class="text-[11px] font-bold text-slate-400">{{ $tx->occurred_at->format('Y-m-d') }}</p></td>
                        <td class="px-6 py-4"><p class="text-[11px] font-bold text-slate-400">{{ $tx->creator->name ?? '—' }}</p></td>
                        <td class="px-6 py-4 text-left">
                            <div class="flex items-center gap-2 justify-end">
                                <button @click="openEdit(@js([
                                    'id' => $tx->id,
                                    'type' => $tx->type,
                                    'amount' => $tx->amount,
                                    'currency' => $tx->currency,
                                    'category' => $tx->category,
                                    'reference_number' => $tx->reference_number,
                                    'recipient' => $tx->recipient,
                                    'notes' => $tx->notes,
                                    'occurred_at' => $tx->occurred_at->format('Y-m-d'),
                                ]))" class="px-3 py-1.5 bg-slate-100 text-slate-600 rounded-lg text-[10px] font-black hover:bg-slate-200 shadow-sm transition-all">تعديل</button>
                                <form action="{{ route('admin.finance.destroy', $tx) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا القيد نهائياً؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-all">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-slate-400 font-bold">لا توجد حركات مطابقة</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transactions->hasPages())
            <div class="p-6 border-t border-slate-50">{{ $transactions->links() }}</div>
        @endif
    </div>

    {{-- مودال تعديل قيد --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="editModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 class="font-black text-lg text-slate-900">تعديل القيد المالي</h3>
                    <button @click="editModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">✕</button>
                </div>
                <form :action="'/admin/finance/transactions/' + current.id" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">المبلغ</label>
                            <input type="number" name="amount" x-model="current.amount" step="0.01" min="0.01" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">العملة</label>
                            <select name="currency" x-model="current.currency" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                                @foreach($currencies as $c)
                                    <option value="{{ $c }}">{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">التصنيف</label>
                        <select name="category" x-model="current.category" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <template x-if="current.type === 'revenue'">
                                <template x-for="(label, key) in @js($revenueCategories)" :key="key">
                                    <option :value="key" x-text="label"></option>
                                </template>
                            </template>
                            <template x-if="current.type === 'expense'">
                                <template x-for="(label, key) in @js($expenseCategories)" :key="key">
                                    <option :value="key" x-text="label"></option>
                                </template>
                            </template>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2" x-text="current.type === 'revenue' ? 'رقم المعاملة/الفاتورة' : 'الجهة/الشخص المستلم'"></label>
                            <input type="text" name="reference_number" x-show="current.type === 'revenue'" x-model="current.reference_number" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <input type="text" name="recipient" x-show="current.type === 'expense'" x-model="current.recipient" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">التاريخ</label>
                            <input type="date" name="occurred_at" x-model="current.occurred_at" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">استبدال الإثبات (اختياري)</label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black file:text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ملاحظات</label>
                        <textarea name="notes" x-model="current.notes" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg transition-all">حفظ التعديلات</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
