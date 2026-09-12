@extends('layouts.admin')

@section('title', 'إدارة الإعلانات')
@section('breadcrumb', 'لوحة الإعلانات')

@section('content')
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<div x-data="{
    showModal: false,
    editMode: false,
    currentAnnouncement: { icon: '', title: '', body: '', content: '', image: '', link_url: '', link_label: '', registration_deadline: '', type: 'info', sort_order: 0, show_in_banner: true },
    storeUrl: '{{ route('admin.announcements.store') }}',
    updateUrl() {
        return this.currentAnnouncement ? '{{ url('/admin/announcements') }}/' + this.currentAnnouncement.id : '';
    }
}" class="max-w-full mx-auto space-y-8">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900">لوحة الإعلانات</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">إعلانات تظهر بشكل بارز أعلى لوحة تحكم الطالب (نتائج، مواعيد، تنبيهات رسمية...)</p>
        </div>
        <button @click="showModal = true; editMode = false; currentAnnouncement = { icon: '', title: '', body: '', content: '', image: '', link_url: '', link_label: '', registration_deadline: '', type: 'info', sort_order: 0, show_in_banner: true }; $nextTick(() => setAnnouncementQuillHtml(''));"
                class="bg-gold-600 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-gold-700 transition-all shadow-lg shadow-gold-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            إضافة إعلان جديد
        </button>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr class="border-b border-slate-100">
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">الإعلان</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">النوع</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">الترتيب</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">الحالة</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @php
                        $typeMap = [
                            'info' => ['bg-navy-100 text-navy-700', 'معلومة'],
                            'warning' => ['bg-amber-100 text-amber-700', 'تنبيه'],
                            'urgent' => ['bg-rose-100 text-rose-700', 'عاجل'],
                        ];
                    @endphp
                    @forelse($announcements as $announcement)
                    <tr class="hover:bg-slate-50/50 transition group">
                        <td class="p-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-gold-50 rounded-xl flex items-center justify-center text-xl shrink-0 overflow-hidden">
                                    {{ $announcement->icon }}
                                </div>
                                <div>
                                    <p class="font-black text-sm text-slate-900 flex items-center gap-1.5">
                                        {{ $announcement->title }}
                                        @if($announcement->link_url)
                                            <span title="يحتوي على رابط">🔗</span>
                                        @endif
                                    </p>
                                    <p class="text-[10px] font-bold text-slate-400 max-w-xs truncate">{{ $announcement->body }}</p>
                                    @if($announcement->registration_deadline)<p class="text-[9px] font-black mt-1 {{ $announcement->registration_deadline->isPast() ? 'text-rose-500' : 'text-orange-500' }}">آخر موعد: {{ $announcement->registration_deadline->format('Y-m-d H:i') }}</p>@endif<p class="text-[9px] font-bold text-slate-300 mt-0.5">👁 {{ $announcement->views_count }} مشاهدة</p>
                                </div>
                            </div>
                        </td>
                        <td class="p-6">
                            <span class="px-3 py-1.5 rounded-xl text-[10px] font-black {{ $typeMap[$announcement->type][0] ?? $typeMap['info'][0] }}">{{ $typeMap[$announcement->type][1] ?? $announcement->type }}</span>
                        </td>
                        <td class="p-6">
                            <p class="font-bold text-sm text-slate-700">{{ $announcement->sort_order }}</p>
                        </td>
                        <td class="p-6">
                            <form action="{{ route('admin.announcements.toggle', $announcement) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" title="{{ $announcement->is_active ? 'إخفاء الإعلان' : 'إظهار الإعلان' }}"
                                        class="px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all {{ $announcement->is_active ? 'bg-emerald-100 text-emerald-600 hover:bg-emerald-200' : 'bg-slate-100 text-slate-400 hover:bg-slate-200' }}">
                                    {{ $announcement->is_active ? '✅ ظاهر' : '🚫 مخفي' }}
                                </button>
                            </form>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <button @click="showModal = true; editMode = true; currentAnnouncement = {{ json_encode(array_merge($announcement->only(['id','icon','title','body','content','link_url','link_label','type','sort_order','show_in_banner']), ['registration_deadline' => optional($announcement->registration_deadline)->format('Y-m-d\TH:i'), 'image' => $announcement->image]), JSON_UNESCAPED_UNICODE) }}; $nextTick(() => setAnnouncementQuillHtml(currentAnnouncement.content || ''));"
                                        class="p-2 bg-gold-100 text-gold-600 rounded-xl hover:bg-gold-100 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا الإعلان؟');">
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
                            <span class="text-5xl block mb-4">📢</span>
                            <p class="text-slate-400 font-bold">لا توجد إعلانات بعد</p>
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
                <div x-show="showModal" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">

                    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="font-black text-lg text-slate-900" x-text="editMode ? 'تعديل الإعلان' : 'إضافة إعلان جديد'"></h3>
                        <button @click="showModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <form :action="editMode ? updateUrl() : storeUrl" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <template x-if="editMode">
                            <input type="hidden" name="_method" value="PATCH">
                        </template>

                        <div class="grid grid-cols-4 gap-3">
                            <div class="col-span-1">
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">أيقونة</label>
                                <input type="text" name="icon" x-model="currentAnnouncement.icon" placeholder="📢" maxlength="10"
                                       class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-3 py-3 text-center text-lg focus:border-gold-500 focus:bg-white outline-none transition">
                            </div>
                            <div class="col-span-3">
                                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">عنوان الإعلان</label>
                                <input type="text" name="title" x-model="currentAnnouncement.title" required
                                       class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">صورة غلاف الإعلان (اختياري)</label>
                            <template x-if="editMode && currentAnnouncement.image">
                                <div class="flex items-center gap-3 mb-2">
                                    <img :src="currentAnnouncement.image" class="w-16 h-16 object-cover rounded-xl border border-slate-100">
                                    <label class="flex items-center gap-1.5 text-[10px] font-bold text-rose-500 cursor-pointer">
                                        <input type="checkbox" name="remove_image" value="1"> إزالة الصورة الحالية
                                    </label>
                                </div>
                            </template>
                            <input type="file" name="image" accept="image/*" id="announcement_image_input"
                                   class="w-full text-xs font-bold text-slate-500 file:ml-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                            <p class="text-[9px] text-slate-400 mt-1">أي صيغة صورة قياسية - بتظهر كاملة بدون أي قص بكارد وصفحة الإعلان</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">نص مختصر (يظهر بالبانر والكارد)</label>
                            <textarea name="body" x-model="currentAnnouncement.body" required rows="2"
                                      class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                        </div>

                        <div class="word-editor-card">
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">المحتوى الكامل (يظهر بصفحة الإعلان المستقلة فقط - اختياري)</label>
                            <p class="text-[9px] text-slate-400 mb-2">تقدر تضيف روابط وصور وعناوين وتنسيق داخل النص من شريط الأدوات. لو تركته فارغاً، بيظهر النص المختصر فقط بصفحة الإعلان.</p>
                            <div class="editor-container"><div id="announcement_content_editor" class="quill-editor"></div></div>
                            <input type="hidden" name="content" id="announcement_content_input" x-ref="contentInput">
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">رابط الإعلان (اختياري)</label>
                            <input type="url" name="link_url" x-model="currentAnnouncement.link_url" placeholder="https://example.com/announcement" dir="ltr"
                                   class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 text-left focus:border-gold-500 focus:bg-white outline-none transition">
                            <p class="text-[10px] text-slate-400 mt-1">الإعلان قابل للضغط دائماً ويوديك لصفحته الكاملة بالموقع - لو حطيت رابط هون، بيوديك لهاد الرابط الخارجي بدلها</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">نص زر الرابط (اختياري)</label>
                            <input type="text" name="link_label" x-model="currentAnnouncement.link_label" placeholder="مثلاً: رابط التسجيل المباشر" maxlength="60"
                                   class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            <p class="text-[10px] text-slate-400 mt-1">النص يلي بيظهر على زر الرابط الخارجي. لو تركته فارغ، بيظهر نص افتراضي.</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">نوع الإعلان</label>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2 mt-4">آخر موعد للتسجيل (اختياري)</label><input type="datetime-local" name="registration_deadline" x-model="currentAnnouncement.registration_deadline" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-orange-500 outline-none" dir="ltr"><label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2 mt-4">نوع الإعلان</label><select name="type" x-model="currentAnnouncement.type"
                                    class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                                <option value="info">معلومة (كحلي)</option>
                                <option value="warning">تنبيه (كهرماني)</option>
                                <option value="urgent">عاجل (أحمر)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">ترتيب الظهور (الأصغر يظهر أولاً)</label>
                            <input type="number" name="sort_order" x-model="currentAnnouncement.sort_order" min="0"
                                   class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>

                        <label class="flex items-center gap-3 rounded-2xl border-2 border-slate-100 bg-slate-50 p-4 cursor-pointer">
                            <input type="checkbox" name="show_in_banner" value="1" x-model="currentAnnouncement.show_in_banner" class="w-5 h-5 rounded text-gold-600 focus:ring-gold-500">
                            <span><strong class="block text-sm text-slate-800">إظهار في بانر لوحة الطالب</strong><small class="text-slate-400">إذا ألغيت الخيار يبقى الإعلان في صفحة الإعلانات فقط.</small></span>
                        </label>

                        <div class="pt-4">
                            <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">
                                <span x-text="editMode ? 'حفظ التعديلات' : 'إضافة الإعلان'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .word-editor-card .editor-container { position: relative; width: 100%; }
    .word-editor-card .ql-toolbar.ql-snow { border: 1px solid rgba(15, 23, 42, 0.06) !important; background: #f8fafc !important; border-top-left-radius: 0.75rem !important; border-top-right-radius: 0.75rem !important; padding: 8px !important; }
    .word-editor-card .ql-container.ql-snow { border: 1px solid rgba(15, 23, 42, 0.06) !important; border-top: none !important; border-bottom-left-radius: 0.75rem !important; border-bottom-right-radius: 0.75rem !important; min-height: 130px; max-height: 300px; overflow-y: auto; background: #ffffff; }
    .word-editor-card .ql-editor { direction: rtl; text-align: right; font-size: 0.85rem; font-weight: 600; line-height: 1.7; color: #334155; padding: 12px !important; }
    .word-editor-card .ql-editor.ql-blank::before { left: auto !important; right: 12px !important; text-align: right; direction: rtl; color: #cbd5e1; font-style: normal; }
    .word-editor-card .ql-editor img { max-width: 100%; height: auto; border-radius: 0.5rem; }
</style>

<script>
// نتحقق من صيغة HEIC/HEIF (صيغة كاميرا آيفون الافتراضية) بدري لأن المتصفح
// والسيرفر ما بيقدروا يعرضوها، فبدل رفض غامض نوقفها برسالة واضحة للأدمن.
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('announcement_image_input');
    if (!input) return;
    input.addEventListener('change', function () {
        const file = input.files[0];
        if (!file) return;
        const isHeic = /\.(heic|heif)$/i.test(file.name) || /^image\/hei[cf]/i.test(file.type || '');
        if (isHeic) {
            alert('صيغة HEIC (صيغة صور آيفون الافتراضية) غير مدعومة. من فضلك حوّل الصورة إلى JPEG أو PNG أولاً ثم أعد رفعها.');
            input.value = '';
        }
    });
});

let announcementQuill = null;

function initAnnouncementQuill() {
    const container = document.querySelector('#announcement_content_editor');
    if (!container || announcementQuill) return;

    announcementQuill = new Quill('#announcement_content_editor', {
        theme: 'snow',
        dir: 'rtl',
        placeholder: 'التفاصيل الكاملة للإعلان...',
        modules: {
            toolbar: {
                container: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    ['link', 'image'],
                    ['clean']
                ],
                handlers: { image: uploadAnnouncementEditorImage }
            }
        }
    });

    announcementQuill.on('text-change', () => {
        document.querySelector('#announcement_content_input').value = announcementQuill.root.innerHTML;
    });
}

function setAnnouncementQuillHtml(html) {
    initAnnouncementQuill();
    if (!announcementQuill) return;
    announcementQuill.root.innerHTML = html || '';
    document.querySelector('#announcement_content_input').value = html || '';
}

function uploadAnnouncementEditorImage() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = async () => {
        const file = input.files[0];
        if (!file) return;

        const isHeic = /\.(heic|heif)$/i.test(file.name) || /^image\/hei[cf]/i.test(file.type || '');
        if (isHeic) {
            alert('صيغة HEIC (صيغة صور آيفون الافتراضية) غير مدعومة. من فضلك حوّل الصورة إلى JPEG أو PNG أولاً ثم أعد رفعها.');
            return;
        }

        const range = announcementQuill.getSelection(true);
        const formData = new FormData();
        formData.append('image', file);

        try {
            const response = await fetch("{{ route('admin.announcements.rich-text.upload-image') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') },
                body: formData
            });
            const data = await response.json();
            if (response.ok && data.url) {
                announcementQuill.insertEmbed(range.index, 'image', data.url, 'user');
                announcementQuill.setSelection(range.index + 1);
                document.querySelector('#announcement_content_input').value = announcementQuill.root.innerHTML;
            } else {
                alert(data.message || 'تعذّر رفع الصورة، الرجاء المحاولة مجدداً.');
            }
        } catch (error) {
            console.error('Image upload error:', error);
            alert('حدث خطأ أثناء رفع الصورة، تحقق من الاتصال بالشبكة.');
        }
    };
    input.click();
}

document.addEventListener('DOMContentLoaded', initAnnouncementQuill);
</script>
@endsection
