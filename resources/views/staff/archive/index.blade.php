@extends('layouts.staff')

@section('title', __('الأرشيف'))
@section('breadcrumb', __('الأرشيف'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{
    uploadModal: false,
    categoryModal: false,
    editModal: false,
    editDoc: {},
    folderModal: false,
    folderEditing: {},
    shareModal: false,
    shareFolder: {},
    openEdit(doc) { this.editDoc = doc; this.editModal = true; },
    openFolderEdit(folder) { this.folderEditing = folder; this.folderModal = true; },
    openShare(folder) { this.shareFolder = folder; this.shareModal = true; }
}">
    <div class="flex items-center justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-xl font-black text-slate-800">{{ __('الأرشيف') }}</h1>
            <p class="text-[11px] text-slate-400 font-bold mt-1">{{ __('فولدرات التقارير والمستندات - زي درايف بالضبط، كل فولدر يشارك مع اللي بدك إياه') }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if($member->canManageArchive())
                <button @click="folderEditing = {}; folderModal = true" class="px-4 py-2.5 bg-slate-50 hover:bg-slate-100 text-slate-600 rounded-xl text-xs font-black transition-all">{{ __('+ فولدر جديد') }}</button>
            @endif
            <button @click="uploadModal = true" class="px-4 py-2.5 bg-gold-600 hover:bg-gold-700 text-white rounded-xl text-xs font-black transition-all">{{ __('📤 رفع مستند') }}</button>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl p-4 text-sm font-bold">{{ __(session('success')) }}</div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-100 text-rose-600 rounded-2xl p-4 text-sm font-bold space-y-1">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    {{-- شبكة الفولدرات --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($folders as $folder)
        <div class="bg-white rounded-[1.75rem] border border-slate-100 shadow-sm overflow-hidden group">
            <a href="{{ route('staff.archive.index', ['category' => $folder->id]) }}" class="block">
                <div class="h-24 bg-gradient-to-br from-navy-100 to-slate-100 relative overflow-hidden">
                    @if($folder->cover_image_url)
                        <img src="{{ $folder->cover_image_url }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-4xl opacity-40">🗂️</div>
                    @endif
                </div>
                <div class="p-4">
                    <p class="font-black text-sm text-slate-800 truncate">{{ $folder->name }}</p>
                    @if($folder->description)
                        <p class="text-[11px] text-slate-400 font-bold mt-1 line-clamp-2">{{ $folder->description }}</p>
                    @endif
                    <p class="text-[10px] text-slate-300 font-bold mt-2">{{ $folder->documents_count }} {{ __('مستند') }}</p>
                </div>
            </a>
            @if($member->canManageArchive())
            <div class="px-4 pb-4 flex gap-2">
                <button @click="openFolderEdit({{ Illuminate\Support\Js::from(['id' => $folder->id, 'name' => $folder->name, 'description' => $folder->description]) }})" class="flex-1 text-[10px] font-black bg-slate-50 text-slate-500 py-2 rounded-lg hover:bg-slate-100 transition">{{ __('✏️ تعديل') }}</button>
                <button @click="openShare({{ Illuminate\Support\Js::from(['id' => $folder->id, 'name' => $folder->name, 'grants' => $folder->permissions->map(fn($p) => ['staff_member_id' => $p->staff_member_id, 'can_view' => $p->can_view, 'can_edit' => $p->can_edit, 'can_add' => $p->can_add, 'can_delete' => $p->can_delete])->values()]) }})" class="flex-1 text-[10px] font-black bg-navy-50 text-navy-700 py-2 rounded-lg hover:bg-navy-100 transition">{{ __('👥 مشاركة') }}</button>
                <form action="{{ url('/staff/archive/categories/' . $folder->id) }}" method="POST"
                      onsubmit="return confirm('حذف فولدر «{{ $folder->name }}» نهائياً؟ رح ينحذف معه {{ $folder->documents_count }} مستند وكل ملفاته. هذا الإجراء لا يمكن التراجع عنه.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-[10px] font-black bg-rose-50 text-rose-500 py-2 px-3 rounded-lg hover:bg-rose-100 transition">🗑️</button>
                </form>
            </div>
            @endif
        </div>
        @empty
        <p class="col-span-full text-center text-xs font-bold text-slate-400 py-8">{{ __('لا توجد فولدرات بعد.') }}</p>
        @endforelse
    </div>

    {{-- فلاتر --}}
    <form method="GET" class="bg-white rounded-[1.5rem] border border-slate-100 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('🔍 ابحث بعنوان المستند...') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
        @if($member->canManageArchive())
        <select name="employee" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">{{ __('كل الموظفين') }}</option>
            @foreach($members as $m)
                <option value="{{ $m->id }}" {{ request('employee') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
            @endforeach
        </select>
        @endif
        <select name="category" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300">
            <option value="">{{ __('كل الفولدرات') }}</option>
            @foreach($folders as $folder)
                <option value="{{ $folder->id }}" {{ request('category') == $folder->id ? 'selected' : '' }}>{{ $folder->name }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300" placeholder="{{ __('من تاريخ') }}">
        <input type="date" name="to" value="{{ request('to') }}" class="bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300" placeholder="{{ __('إلى تاريخ') }}">
        <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white rounded-xl px-4 py-2.5 text-xs font-black transition-all">{{ __('تصفية') }}</button>
    </form>

    {{-- قائمة المستندات --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('العنوان') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الفولدر') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('الموظف') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('التاريخ') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase">{{ __('التقييم') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase text-left">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($documents as $doc)
                    <tr class="hover:bg-slate-50/80 transition-all">
                        <td class="px-6 py-5">
                            <p class="text-xs font-black text-slate-800">{{ $doc->title }}</p>
                            @if($doc->sourceTask)
                                <p class="text-[10px] text-slate-400 font-bold mt-0.5">{{ __('🔗 مؤرشفة تلقائياً من مهمة معتمدة') }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-5"><span class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-navy-50 text-navy-700">{{ $doc->category->name }}</span></td>
                        <td class="px-6 py-5"><p class="text-xs font-bold text-slate-600">{{ $doc->staffMember->name ?? '—' }}</p></td>
                        <td class="px-6 py-5"><p class="text-[11px] font-bold text-slate-500">{{ $doc->worked_at?->format('Y-m-d') }}</p></td>
                        <td class="px-6 py-5">
                            @if($doc->rating)
                                <span class="text-amber-500 text-xs">{{ str_repeat('★', $doc->rating) }}{{ str_repeat('☆', 5 - $doc->rating) }}</span>
                            @else
                                <span class="text-[10px] text-slate-300 font-bold">{{ __('بدون تقييم') }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex items-center justify-end gap-2">
                                @if($doc->file_path)
                                    <a href="{{ $doc->file_url }}" target="_blank" class="p-2 bg-slate-50 hover:bg-navy-100 text-slate-400 hover:text-navy-700 rounded-xl border transition-all" title="{{ __('عرض الملف') }}">📎</a>
                                @endif
                                @if($doc->external_link)
                                    <a href="{{ $doc->external_link }}" target="_blank" class="p-2 bg-slate-50 hover:bg-navy-100 text-slate-400 hover:text-navy-700 rounded-xl border transition-all" title="{{ __('فتح الرابط') }}">🔗</a>
                                @endif
                                @if($member->canEditInFolder($doc->category))
                                    <button @click="openEdit({{ Illuminate\Support\Js::from(['id' => $doc->id, 'title' => $doc->title, 'category_id' => $doc->category_id, 'rating' => $doc->rating, 'rating_note' => $doc->rating_note]) }})" class="p-2 bg-slate-50 hover:bg-gold-100 hover:text-gold-600 text-slate-400 rounded-xl border transition-all">✏️</button>
                                @endif
                                @if($member->canDeleteInFolder($doc->category))
                                    <form action="{{ route('staff.archive.destroy', $doc) }}" method="POST" onsubmit="return confirm('حذف هذا المستند نهائياً؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-2 bg-slate-50 hover:bg-rose-50 hover:text-rose-600 text-slate-400 rounded-xl border transition-all">🗑️</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="p-10 text-center text-xs font-bold text-slate-400">{{ __('لا توجد مستندات مؤرشفة بعد.') }}</td></tr>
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
                    <h3 class="font-black text-lg text-slate-900">{{ __('رفع مستند للأرشيف') }}</h3>
                    <button @click="uploadModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form action="{{ route('staff.archive.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('عنوان المستند') }}</label>
                        <input type="text" name="title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الفولدر') }}</label>
                        <select name="category_id" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            @foreach($folders as $folder)
                                @if($member->canAddToFolder($folder))
                                    <option value="{{ $folder->id }}">{{ $folder->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    @if($member->canManageArchive())
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الموظف صاحب العمل') }}</label>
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
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('تاريخ العمل') }}</label>
                        <input type="date" name="worked_at" value="{{ now()->toDateString() }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ملف') }}</label>
                        <input type="file" name="file" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('أو رابط خارجي') }}</label>
                        <input type="url" name="external_link" dir="ltr" placeholder="https://..." class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-left focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    @if($member->canManageArchive())
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التقييم (اختياري)') }}</label>
                        <select name="rating" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('بدون تقييم') }}</option>
                            <option value="1">★☆☆☆☆</option>
                            <option value="2">★★☆☆☆</option>
                            <option value="3">★★★☆☆</option>
                            <option value="4">★★★★☆</option>
                            <option value="5">★★★★★</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ملاحظة التقييم (اختياري)') }}</label>
                        <textarea name="rating_note" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    @endif
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 transition-all">{{ __('حفظ بالأرشيف') }}</button>
                </form>
            </div>
        </div>
    </div>

    @if($member->canManageArchive())
    {{-- مودال إنشاء/تعديل فولدر --}}
    <div x-show="folderModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="folderModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div x-show="folderModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-sm pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900" x-text="folderEditing.id ? 'تعديل الفولدر' : 'فولدر جديد'"></h3>
                    <button @click="folderModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form :action="folderEditing.id ? '{{ url('/staff/archive/categories') }}/' + folderEditing.id : '{{ route('staff.archive.categories.store') }}'" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <template x-if="folderEditing.id"><input type="hidden" name="_method" value="PUT"></template>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('اسم الفولدر') }}</label>
                        <input type="text" name="name" x-model="folderEditing.name" required placeholder="{{ __('مثال: التقارير المالية') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الوصف (اختياري)') }}</label>
                        <textarea name="description" x-model="folderEditing.description" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('صورة غلاف (اختياري)') }}</label>
                        <input type="file" name="cover_image" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-xs font-bold">
                    </div>
                    <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 transition-all">{{ __('حفظ') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- مودال مشاركة فولدر --}}
    <div x-show="shareModal" x-cloak class="fixed inset-0 z-[100]" x-data="{
        grants: @js($members->map(fn($m) => ['staff_member_id' => $m->id, 'name' => $m->name, 'can_view' => false, 'can_edit' => false, 'can_add' => false, 'can_delete' => false])),
        syncFromExisting() {
            this.grants.forEach(g => { g.can_view = false; g.can_edit = false; g.can_add = false; g.can_delete = false; });
            (shareFolder.grants || []).forEach(existing => {
                const g = this.grants.find(x => x.staff_member_id === existing.staff_member_id);
                if (g) { g.can_view = existing.can_view; g.can_edit = existing.can_edit; g.can_add = existing.can_add; g.can_delete = existing.can_delete; }
            });
        }
    }" x-init="$watch('shareFolder', () => syncFromExisting())">
        <div @click="shareModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div x-show="shareModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900" x-text="'مشاركة: ' + shareFolder.name"></h3>
                    <button @click="shareModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form :action="'{{ url('/staff/archive/categories') }}/' + shareFolder.id + '/share'" method="POST" class="p-6 space-y-3">
                    @csrf
                    <p class="text-[10px] text-slate-400 font-bold mb-3">{{ __('حدد لكل موظف الصلاحيات اللي بدك تعطيه إياها بهالفولدر تحديداً') }}</p>
                    <template x-for="(g, i) in grants" :key="g.staff_member_id">
                        <div class="border border-slate-100 rounded-xl p-3 space-y-2">
                            <input type="hidden" :name="'grants[' + i + '][staff_member_id]'" :value="g.staff_member_id">
                            <p class="text-xs font-black text-slate-700" x-text="g.name"></p>
                            <div class="flex flex-wrap gap-3">
                                <label class="flex items-center gap-1.5 text-[10px] font-bold text-slate-500 cursor-pointer">
                                    <input type="checkbox" :name="'grants[' + i + '][can_view]'" value="1" x-model="g.can_view" class="w-3.5 h-3.5 rounded text-gold-600"> {{ __('عرض') }}
                                </label>
                                <label class="flex items-center gap-1.5 text-[10px] font-bold text-slate-500 cursor-pointer">
                                    <input type="checkbox" :name="'grants[' + i + '][can_add]'" value="1" x-model="g.can_add" class="w-3.5 h-3.5 rounded text-gold-600"> {{ __('إضافة') }}
                                </label>
                                <label class="flex items-center gap-1.5 text-[10px] font-bold text-slate-500 cursor-pointer">
                                    <input type="checkbox" :name="'grants[' + i + '][can_edit]'" value="1" x-model="g.can_edit" class="w-3.5 h-3.5 rounded text-gold-600"> {{ __('تعديل') }}
                                </label>
                                <label class="flex items-center gap-1.5 text-[10px] font-bold text-slate-500 cursor-pointer">
                                    <input type="checkbox" :name="'grants[' + i + '][can_delete]'" value="1" x-model="g.can_delete" class="w-3.5 h-3.5 rounded text-gold-600"> {{ __('حذف') }}
                                </label>
                            </div>
                        </div>
                    </template>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 transition-all mt-2">{{ __('حفظ المشاركة') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- مودال تعديل مستند --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div x-show="editModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">{{ __('تعديل المستند') }}</h3>
                    <button @click="editModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form :action="'/staff/archive/' + editDoc.id" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('العنوان') }}</label>
                        <input type="text" name="title" x-model="editDoc.title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الفولدر') }}</label>
                        <select name="category_id" x-model="editDoc.category_id" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            @foreach($folders as $folder)
                                <option value="{{ $folder->id }}">{{ $folder->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التقييم (اختياري)') }}</label>
                        <select name="rating" x-model="editDoc.rating" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('بدون تقييم') }}</option>
                            <option value="1">★☆☆☆☆</option>
                            <option value="2">★★☆☆☆</option>
                            <option value="3">★★★☆☆</option>
                            <option value="4">★★★★☆</option>
                            <option value="5">★★★★★</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ملاحظة التقييم (اختياري)') }}</label>
                        <textarea name="rating_note" x-model="editDoc.rating_note" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 transition-all">{{ __('حفظ التعديلات') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
