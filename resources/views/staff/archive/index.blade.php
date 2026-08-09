@extends('layouts.staff')

@section('title', 'الأرشيف')
@section('breadcrumb', 'الأرشيف')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{
    uploadModal: false,
    categoryModal: false,
    editModal: false,
    editDoc: {},
    openEdit(doc) { this.editDoc = doc; this.editModal = true; }
}">
    <div class="flex items-center justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-xl font-black text-slate-800">الأرشيف</h1>
            <p class="text-[11px] text-slate-400 font-bold mt-1">تقارير ومستندات العمل، مصنّفة حسب القسم</p>
        </div>
        <div class="flex items-center gap-2">
            @if($member->canManageArchive())
                <button @click="categoryModal = true" class="px-4 py-2.5 bg-slate-50 hover:bg-slate-100 text-slate-600 rounded-xl text-xs font-black transition-all">+ قسم جديد</button>
            @endif
            <button @click="uploadModal = true" class="px-4 py-2.5 bg-gold-600 hover:bg-gold-700 text-white rounded-xl text-xs font-black transition-all">📤 رفع مستند</button>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl p-4 text-sm font-bold">{{ session('success') }}</div>
    @endif

    {{-- فلاتر --}}
    <form method="GET" class="bg-white rounded-[1.5rem] border border-slate-100 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="🔍 ابحث بعنوان المستند..." class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
        @if($member->canManageArchive())
        <select name="employee" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">كل الموظفين</option>
            @foreach($members as $m)
                <option value="{{ $m->id }}" {{ request('employee') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
            @endforeach
        </select>
        @endif
        <select name="category" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">كل الأقسام</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300" placeholder="من تاريخ">
        <input type="date" name="to" value="{{ request('to') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300" placeholder="إلى تاريخ">
        <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white rounded-xl px-4 py-2.5 text-xs font-black transition-all">تصفية</button>
    </form>

    {{-- قائمة المستندات --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">العنوان</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">القسم</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">الموظف</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">التاريخ</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">التقييم</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($documents as $doc)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-5">
                            <p class="text-xs font-black text-slate-800">{{ $doc->title }}</p>
                            @if($doc->sourceTask)
                                <p class="text-[10px] text-slate-400 font-bold mt-0.5">🔗 مؤرشفة تلقائياً من مهمة معتمدة</p>
                            @endif
                        </td>
                        <td class="px-6 py-5"><span class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-navy-50 text-navy-700">{{ $doc->category->name }}</span></td>
                        <td class="px-6 py-5"><p class="text-xs font-bold text-slate-600">{{ $doc->staffMember->name ?? '—' }}</p></td>
                        <td class="px-6 py-5"><p class="text-[11px] font-bold text-slate-500">{{ $doc->worked_at?->format('Y-m-d') }}</p></td>
                        <td class="px-6 py-5">
                            @if($doc->rating)
                                <span class="text-amber-500 text-xs">{{ str_repeat('★', $doc->rating) }}{{ str_repeat('☆', 5 - $doc->rating) }}</span>
                            @else
                                <span class="text-[10px] text-slate-300 font-bold">بدون تقييم</span>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex items-center justify-end gap-2">
                                @if($doc->file_path)
                                    <a href="{{ $doc->file_url }}" target="_blank" class="p-2 bg-slate-50 hover:bg-navy-100 text-slate-400 hover:text-navy-700 rounded-xl border transition-all" title="عرض الملف">📎</a>
                                @endif
                                @if($doc->external_link)
                                    <a href="{{ $doc->external_link }}" target="_blank" class="p-2 bg-slate-50 hover:bg-navy-100 text-slate-400 hover:text-navy-700 rounded-xl border transition-all" title="فتح الرابط">🔗</a>
                                @endif
                                @if($member->canManageArchive())
                                    <button @click="openEdit({{ Illuminate\Support\Js::from(['id' => $doc->id, 'title' => $doc->title, 'category_id' => $doc->category_id, 'rating' => $doc->rating, 'rating_note' => $doc->rating_note]) }})" class="p-2 bg-slate-50 hover:bg-gold-100 hover:text-gold-600 text-slate-400 rounded-xl border transition-all">✏️</button>
                                    <form action="{{ route('staff.archive.destroy', $doc) }}" method="POST" onsubmit="return confirm('حذف هذا المستند نهائياً؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-2 bg-slate-50 hover:bg-rose-50 hover:text-rose-600 text-slate-400 rounded-xl border transition-all">🗑️</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="p-10 text-center text-xs font-bold text-slate-400">لا توجد مستندات مؤرشفة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($documents->hasPages())
        <div class="p-5 border-t border-slate-50 bg-slate-50/50">{{ $documents->links() }}</div>
        @endif
    </div>

    {{-- مودال رفع مستند --}}
    <div x-show="uploadModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="uploadModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div x-show="uploadModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">رفع مستند للأرشيف</h3>
                    <button @click="uploadModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form action="{{ route('staff.archive.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">عنوان المستند</label>
                        <input type="text" name="title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">القسم</label>
                        <select name="category_id" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($member->canManageArchive())
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">الموظف صاحب العمل</label>
                        <select name="staff_member_id" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            @foreach($members as $m)
                                <option value="{{ $m->id }}" {{ $m->id === $member->id ? 'selected' : '' }}>{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @else
                        <input type="hidden" name="staff_member_id" value="{{ $member->id }}">
                    @endif
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">تاريخ العمل</label>
                        <input type="date" name="worked_at" value="{{ now()->toDateString() }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ملف</label>
                        <input type="file" name="file" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">أو رابط خارجي</label>
                        <input type="url" name="external_link" dir="ltr" placeholder="https://..." class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-left focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    @if($member->canManageArchive())
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">التقييم (اختياري)</label>
                        <select name="rating" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">بدون تقييم</option>
                            <option value="1">★☆☆☆☆</option>
                            <option value="2">★★☆☆☆</option>
                            <option value="3">★★★☆☆</option>
                            <option value="4">★★★★☆</option>
                            <option value="5">★★★★★</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ملاحظة التقييم (اختياري)</label>
                        <textarea name="rating_note" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    @endif
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 transition-all">حفظ بالأرشيف</button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال قسم جديد --}}
    @if($member->canManageArchive())
    <div x-show="categoryModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="categoryModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div x-show="categoryModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-sm pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">قسم أرشيف جديد</h3>
                    <button @click="categoryModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form action="{{ route('staff.archive.categories.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="text" name="name" required placeholder="مثال: التقارير المالية" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 transition-all">إضافة القسم</button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال تعديل مستند --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div x-show="editModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">تعديل المستند</h3>
                    <button @click="editModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form :action="'/staff/archive/' + editDoc.id" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">العنوان</label>
                        <input type="text" name="title" x-model="editDoc.title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">القسم</label>
                        <select name="category_id" x-model="editDoc.category_id" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">التقييم (اختياري)</label>
                        <select name="rating" x-model="editDoc.rating" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">بدون تقييم</option>
                            <option value="1">★☆☆☆☆</option>
                            <option value="2">★★☆☆☆</option>
                            <option value="3">★★★☆☆</option>
                            <option value="4">★★★★☆</option>
                            <option value="5">★★★★★</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ملاحظة التقييم (اختياري)</label>
                        <textarea name="rating_note" x-model="editDoc.rating_note" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 transition-all">حفظ التعديلات</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
