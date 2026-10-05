@extends('layouts.admin')

@section('title', __('إدارة التجارب'))
@section('breadcrumb', __('تجارب الطلاب'))

@section('content')
<div x-data="{
    showModal: false,
    editMode: false,
    activeFilter: 'all',
    currentTestimonial: { name: '', university: '', university_url: '', content: '', rating: 5, avatar: '', user_id: '', is_active: true },
    storeUrl: '{{ route('admin.testimonials.store') }}',
    updateUrl() {
        return this.currentTestimonial ? '{{ url('/admin/testimonials') }}/' + this.currentTestimonial.id : '';
    }
}" class="max-w-full mx-auto space-y-8">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            {{ __(session('success')) }}
        </div>
    @endif

    @if($errors->any())
        <div x-data="{ show: true }" x-show="show" x-init="showModal = true; editMode = {{ old('_method') === 'PATCH' ? 'true' : 'false' }}"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] max-w-lg p-4 bg-rose-500 text-white rounded-2xl font-black text-sm shadow-2xl">
            <ul class="list-disc pr-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900">{{ __('تجارب الطلاب') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('إدارة تجارب الطلاب المعروضة في صفحة الخدمات') }}</p>
        </div>
        <button @click="showModal = true; editMode = false; currentTestimonial = { name: '', university: '', university_url: '', content: '', rating: 5, avatar: '', user_id: '', is_active: true };"
                class="bg-gold-600 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-gold-700 transition-all shadow-lg shadow-gold-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            {{ __('إضافة تجربة جديدة') }}
        </button>
    </div>

    {{-- فلاتر حسب حالة المراجعة --}}
    <div class="flex items-center gap-2 flex-wrap">
        <button @click="activeFilter = 'all'" :class="activeFilter === 'all' ? 'bg-gold-600 text-white' : 'bg-white text-slate-500 border border-slate-100'" class="px-4 py-2 rounded-xl text-xs font-black transition-all">
            {{ __('الكل') }} <span class="opacity-70">({{ $counts['all'] }})</span>
        </button>
        <button @click="activeFilter = 'pending'" :class="activeFilter === 'pending' ? 'bg-amber-500 text-white' : 'bg-white text-slate-500 border border-slate-100'" class="px-4 py-2 rounded-xl text-xs font-black transition-all">
            {{ __('قيد المراجعة') }} <span class="opacity-70">({{ $counts['pending'] }})</span>
        </button>
        <button @click="activeFilter = 'approved'" :class="activeFilter === 'approved' ? 'bg-emerald-500 text-white' : 'bg-white text-slate-500 border border-slate-100'" class="px-4 py-2 rounded-xl text-xs font-black transition-all">
            {{ __('مقبولة') }} <span class="opacity-70">({{ $counts['approved'] }})</span>
        </button>
        <button @click="activeFilter = 'rejected'" :class="activeFilter === 'rejected' ? 'bg-rose-500 text-white' : 'bg-white text-slate-500 border border-slate-100'" class="px-4 py-2 rounded-xl text-xs font-black transition-all">
            {{ __('مرفوضة') }} <span class="opacity-70">({{ $counts['rejected'] }})</span>
        </button>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr class="border-b border-slate-100">
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الطالب') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الجامعة') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('التقييم') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الحالة') }}</th>
                        <th class="p-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($testimonials as $testimonial)
                    <tr class="hover:bg-slate-50/50 transition group" x-show="activeFilter === 'all' || activeFilter === '{{ $testimonial->status }}'">
                        <td class="p-6">
                            <div class="flex items-center gap-4">
                                <img src="{{ $testimonial->avatar ?? 'https://ui-avatars.com/api/?name=' . urlencode($testimonial->name) . '&background=6366f1&color=fff' }}"
                                     class="w-12 h-12 rounded-xl object-cover shadow-sm" alt="{{ $testimonial->name }}">
                                <div>
                                    <p class="font-black text-sm text-slate-900">{{ $testimonial->name }}</p>
                                    @if($testimonial->user)
                                        <p class="text-[10px] font-bold text-gold-500">{{ __('طالب مسجل #') }}{{ $testimonial->user->id }}</p>
                                    @else
                                        <p class="text-[10px] font-bold text-slate-400">{{ __('ضيف') }}</p>
                                    @endif
                                </div>
                        </td>
                        <td class="p-6">
                            @if($testimonial->university_url)
                                <a href="{{ $testimonial->university_url }}" target="_blank" rel="noopener" class="font-bold text-sm text-gold-600 hover:underline">{{ $testimonial->university }} ↗</a>
                            @else
                                <p class="font-bold text-sm text-slate-700">{{ $testimonial->university }}</p>
                            @endif
                        </td>
                        <td class="p-6">
                            <div class="text-amber-400 text-lg">
                                @for($i = 0; $i < $testimonial->rating; $i++)★@endfor
                            </div>
                        </td>
                        <td class="p-6 space-y-2">
                            @php
                                $statusMap = [
                                    'pending' => ['bg-amber-100 text-amber-700', 'قيد المراجعة'],
                                    'approved' => ['bg-emerald-100 text-emerald-700', 'مقبولة'],
                                    'rejected' => ['bg-rose-100 text-rose-700', 'مرفوضة'],
                                ];
                                $statusInfo = $statusMap[$testimonial->status] ?? $statusMap['approved'];
                            @endphp
                            <span class="block w-fit px-3 py-1 rounded-lg text-[10px] font-black {{ $statusInfo[0] }}">{{ $statusInfo[1] }}</span>
                            <form action="{{ route('admin.testimonials.toggle', $testimonial) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all {{ $testimonial->is_active ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">
                                    {{ $testimonial->is_active ? 'ظاهر' : 'مخفي' }}
                                </button>
                            </form>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2 flex-wrap">
                                @if($testimonial->status === 'pending')
                                    <form action="{{ route('admin.testimonials.approve', $testimonial) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-50 text-emerald-600 rounded-xl text-[10px] font-black hover:bg-emerald-100 transition">{{ __('قبول') }}</button>
                                    </form>
                                    <button type="button" onclick="document.getElementById('reject-note-{{ $testimonial->id }}').classList.toggle('hidden')"
                                            class="px-3 py-1.5 bg-rose-50 text-rose-600 rounded-xl text-[10px] font-black hover:bg-rose-100 transition">{{ __('رفض') }}</button>
                                @endif
                                <button @click="showModal = true; editMode = true; currentTestimonial = {{ json_encode($testimonial->toArray(), JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }};"
                                        class="p-2 bg-gold-100 text-gold-600 rounded-xl hover:bg-gold-100 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <form action="{{ route('admin.testimonials.destroy', $testimonial) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 bg-rose-50 text-rose-600 rounded-xl hover:bg-rose-100 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>

                                @if($testimonial->status === 'pending')
                                <div id="reject-note-{{ $testimonial->id }}" class="hidden w-full mt-2">
                                    <form action="{{ route('admin.testimonials.reject', $testimonial) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="admin_note" placeholder="{{ __('سبب الرفض (اختياري)') }}" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold min-w-[160px]">
                                        <button type="submit" class="bg-rose-600 text-white rounded-xl px-4 py-2 text-[10px] font-black hover:bg-rose-700 transition shrink-0">{{ __('تأكيد الرفض') }}</button>
                                    </form>
                                </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-12 text-center">
                            <span class="text-5xl block mb-4">💬</span>
                            <p class="text-slate-400 font-bold">{{ __('لا توجد تجارب مسجلة حالياً') }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- Modal -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-[100]">
        <!-- Backdrop -->
        <div @click="showModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        
        <!-- Modal Content -->
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="showModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">
                
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900" x-text="editMode ? 'تعديل التجربة' : 'إضافة تجربة جديدة'"></h3>
                    <button @click="showModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form :action="editMode ? updateUrl() : storeUrl" method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PATCH">
                    </template>

                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('اسم الطالب') }}</label>
                        <input type="text" name="name" x-model="currentTestimonial.name" required
                               class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الجامعة') }}</label>
                        <input type="text" name="university" x-model="currentTestimonial.university" required
                               class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رابط موقع الجامعة (اختياري)') }}</label>
                        <input type="url" name="university_url" x-model="currentTestimonial.university_url" placeholder="https://university.edu" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('محتوى التجربة') }}</label>
                        <textarea name="content" rows="3" required x-model="currentTestimonial.content"
                                  class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التقييم (1-5)') }}</label>
                            <input type="number" name="rating" min="1" max="5" x-model="currentTestimonial.rating" required
                                   class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رابط الصورة (اختياري)') }}</label>
                            <input type="url" name="avatar" x-model="currentTestimonial.avatar"
                                   class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>

                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('ربط بطالب مسجل (اختياري)') }}</label>
                        <select name="user_id" x-model="currentTestimonial.user_id"
                                class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                            <option value="">{{ __('-- بدون ربط --') }}</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}">{{ $student->name }} (#{{ $student->id }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1" x-model="currentTestimonial.is_active" class="w-5 h-5 text-gold-600 rounded border-slate-300 focus:ring-gold-500">
                        <label for="is_active" class="text-sm font-bold text-slate-700">{{ __('نشط ومعروض في الموقع') }}</label>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">
                            <span x-text="editMode ? 'حفظ التعديلات' : 'إضافة التجربة'"></span>
                        </button>
                    </div>
                </form>
            </div>
    </div>
@endsection
