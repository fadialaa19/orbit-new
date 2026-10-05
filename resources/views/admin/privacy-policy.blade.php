@extends('layouts.admin')
@section('title', __('تعديل سياسات الخصوصية'))
@section('breadcrumb', __('سياسات الخصوصية'))
@section('content')
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script src="{{ asset('assets/js/rich-text-editor.js') }}?v=1"></script>
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div><h1 class="text-2xl font-black">{{ __('تعديل سياسات الخصوصية') }}</h1>
        <p class="text-sm text-slate-500 mt-2">{{ __('تظهر التعديلات بعد الحفظ في صفحة السياسات ونافذة التسجيل.') }}</p></div>
        <a href="{{ route('guest.privacy-policy') }}" target="_blank" rel="noopener" class="text-gold-600 underline">{{ __('معاينة صفحة السياسات') }}</a>
    </div>
    @if(session('success'))<div role="status" class="p-4 bg-emerald-50 text-emerald-700 rounded-xl">{{ session('success') }}</div>@endif
    <form method="POST" action="{{ route('admin.privacy-policy.update') }}" id="policy-form" class="space-y-6">
        @csrf @method('PUT')
        @foreach(['ar' => [__('السياسات بالعربية'), $contentAr], 'en' => [__('السياسات بالإنجليزية'), $contentEn]] as $locale => [$label, $html])
        <section class="word-editor-card bg-white rounded-2xl border border-slate-200 p-5" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
            <h2 class="font-bold mb-4">{{ $label }}</h2>
            <textarea name="content_{{ $locale }}" id="content-{{ $locale }}" hidden>{{ old('content_'.$locale, $html) }}</textarea>
            <div class="editor-container"><div id="editor-{{ $locale }}" class="quill-editor"></div></div>
            @error('content_'.$locale)<p role="alert" class="text-red-600 mt-2">{{ $message }}</p>@enderror
        </section>
        @endforeach
        <button type="submit" class="bg-gold-500 text-white rounded-xl px-6 py-3 font-bold">{{ __('حفظ السياسات') }}</button>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const editors = ['ar', 'en'].map(locale => {
        const input = document.getElementById('content-' + locale);
        const html = input.value;
        const editor = OrbitRichText.create(document.getElementById('editor-' + locale), input);
        OrbitRichText.setHtml(editor, input, html);
        editor.root.dir = locale === 'ar' ? 'rtl' : 'ltr';
        editor.getModule('toolbar').container.querySelector('.ql-image')?.remove();
        return { editor, input };
    });
    document.getElementById('policy-form').addEventListener('submit', () => {
        editors.forEach(({ editor, input }) => OrbitRichText.sync(editor, input));
    });
});
</script>
@endsection
