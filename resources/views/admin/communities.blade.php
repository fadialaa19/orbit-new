@extends('layouts.admin')

@section('title', __('إدارة المجتمعات'))
@section('breadcrumb', __('المجتمعات'))

@section('content')
<div x-data="{
    showModal: false,
    editMode: false,
    currentCommunity: { name: '', description: '', type: 'discussion', icon: '', image: null },
    storeUrl: '{{ route('admin.communities.store') }}',
    updateUrl() {
        return this.currentCommunity ? '{{ url('/admin/communities') }}/' + this.currentCommunity.id : '';
    }
}" class="max-w-full mx-auto space-y-8">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            {{ __(session('success')) }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900">{{ __('المجتمعات') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('إدارة مجتمعات النقاش والتعليمات بين الطلاب') }}</p>
        </div>
        <button @click="showModal = true; editMode = false; currentCommunity = { name: '', description: '', type: 'discussion', icon: '', image: null };"
                class="bg-gold-600 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-gold-700 transition-all shadow-lg shadow-gold-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            {{ __('إنشاء مجتمع جديد') }}
        </button>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr class="border-b border-slate-100">
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('المجتمع') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('النوع') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الرسائل') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الحالة') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($communities as $community)
                    <tr class="hover:bg-slate-50/50 transition group">
                        <td class="p-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gold-50 rounded-xl flex items-center justify-center text-xl shrink-0 overflow-hidden">
                                    @if($community->image)
                                        <img src="{{ $community->image }}" class="w-full h-full object-cover">
                                    @else
                                        {{ $community->icon ?: ($community->type === 'announcement' ? '📢' : '💬') }}
                                    @endif
                                </div>
                                <div>
                                    <p class="font-black text-sm text-slate-900">{{ $community->name }}</p>
                                    @if($community->description)
                                        <p class="text-[10px] font-bold text-slate-400 max-w-xs truncate">{{ $community->description }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="p-6">
                            <span class="px-3 py-1.5 rounded-xl text-[10px] font-black {{ $community->type === 'announcement' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ $community->type === 'announcement' ? 'تعليمات (الإدارة فقط)' : 'نقاش مفتوح' }}
                            </span>
                        </td>
                        <td class="p-6">
                            <p class="font-bold text-sm text-slate-700">{{ $community->messages_count }}</p>
                        </td>
                        <td class="p-6">
                            <form action="{{ route('admin.communities.toggle', $community) }}" method="POST" class="inline"
                                  onsubmit="return {{ $community->is_active ? 'confirm(\'هل تريد إغلاق هذا المجتمع؟ لن يظهر بعدها للطلاب في قائمة المجتمعات حتى تعيد فتحه.\')' : 'true' }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" title="{{ $community->is_active ? 'إغلاق المجتمع أمام الطلاب' : 'فتح المجتمع أمام الطلاب' }}"
                                        class="px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all {{ $community->is_active ? 'bg-emerald-100 text-emerald-600 hover:bg-emerald-200' : 'bg-slate-100 text-slate-400 hover:bg-slate-200' }}">
                                    {{ $community->is_active ? '🔓 مفتوح' : '🔒 مغلق' }}
                                </button>
                            </form>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('dashboard.community') }}?open={{ $community->id }}" target="_blank"
                                   class="px-3 py-1.5 bg-navy-900 text-white rounded-xl text-[10px] font-black hover:bg-navy-800 transition">{{ __('فتح المحادثة') }}</a>
                                <button @click="showModal = true; editMode = true; currentCommunity = {{ json_encode(array_merge($community->only(['id','name','description','type','icon']), ['image' => $community->image]), JSON_UNESCAPED_UNICODE) }};"
                                        class="p-2 bg-gold-100 text-gold-600 rounded-xl hover:bg-gold-100 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <form action="{{ route('admin.communities.destroy', $community) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا المجتمع؟ سيتم حذف كل رسائله.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 bg-rose-50 text-rose-600 rounded-xl hover:bg-rose-100 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-12 text-center">
                            <span class="text-5xl block mb-4">🌐</span>
                            <p class="text-slate-400 font-bold">{{ __('لا توجد مجتمعات بعد') }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Modal -->
        <div x-show="showModal" x-cloak class="fixed inset-0 z-[100]">
            <div @click="showModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
                <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">

                    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="font-black text-lg text-slate-900" x-text="editMode ? 'تعديل المجتمع' : 'إنشاء مجتمع جديد'"></h3>
                        <button @click="showModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form :action="editMode ? updateUrl() : storeUrl" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <template x-if="editMode">
                            <input type="hidden" name="_method" value="PATCH">
                        </template>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('صورة المجتمع (اختياري)') }}</label>
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-14 h-14 rounded-xl bg-slate-50 border-2 border-slate-100 overflow-hidden flex items-center justify-center text-slate-300 shrink-0">
                                    <img x-show="currentCommunity.image" :src="currentCommunity.image" class="w-full h-full object-cover">
                                    <span x-show="!currentCommunity.image" class="text-xl">🖼️</span>
                                </div>
                                <input type="file" name="image" accept="image/*"
                                       class="flex-1 text-xs font-bold text-slate-500 file:ml-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black">
                            </div>
                            <input type="url" name="image_url" x-model="currentCommunity.image" placeholder="{{ __('أو الصق رابط صورة مباشر (https://...)') }}"
                                   class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition" dir="ltr">
                            <p class="text-[10px] text-slate-400 mt-1">{{ __('ارفع ملف صورة أو الصق رابطها - رفع الملف له الأولوية لو وُجد الاثنين معاً') }}</p>
                        </div>

                        <div class="grid grid-cols-4 gap-3">
                            <div class="col-span-1">
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('أيقونة') }}</label>
                                <input type="text" name="icon" x-model="currentCommunity.icon" placeholder="💬" maxlength="4"
                                       class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-3 py-3 text-center text-lg focus:border-gold-500 focus:bg-white outline-none transition">
                            </div>
                            <div class="col-span-3">
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('اسم المجتمع') }}</label>
                                <input type="text" name="name" x-model="currentCommunity.name" required
                                       class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('وصف مختصر (اختياري)') }}</label>
                            <textarea name="description" rows="2" x-model="currentCommunity.description"
                                      class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('نوع المجتمع') }}</label>
                            <select name="type" x-model="currentCommunity.type"
                                    class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="discussion">{{ __('نقاش مفتوح - أي طالب يقدر يكتب') }}</option>
                                <option value="announcement">{{ __('تعليمات - الإدارة بس تكتب، الطلاب يقرؤوا') }}</option>
                            </select>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">
                                <span x-text="editMode ? 'حفظ التعديلات' : 'إنشاء المجتمع'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
