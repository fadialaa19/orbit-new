@extends('layouts.admin')
@section('title', __('إدارة المساعد الذكي'))
@section('breadcrumb', __('إدارة المساعد الذكي'))
@section('content')
<div class="orbit-ui">
<div class="space-y-6">
    <x-orbit-page-header :title="__('إدارة المساعد الذكي')" :subtitle="$providerReady ? __('مزود الذكاء الاصطناعي مضبوط') : __('أضف مفتاح مزود الذكاء الاصطناعي في الإعدادات لتشغيل المساعد.')" />
    <p class="orbit-record">{{ __('تعليمات المحادثة هنا خاصة بالبوت. ملفات مواصفات تطوير الموقع لا تُستخدم تلقائياً كتعليمات للمحادثة.') }}</p>
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    <form action="{{ route('admin.ai.update') }}" method="POST" class="bg-white rounded-2xl border p-6 space-y-4">
        @csrf @method('PUT')
        <label class="block">{{ __('البرومبت الأساسي') }}<textarea name="system_prompt" rows="12" required class="w-full border rounded-xl p-3">{{ old('system_prompt', $configuration->system_prompt) }}</textarea></label>
        <label class="block">{{ __('الأوامر والإرشادات الإضافية') }}<textarea name="instructions" rows="6" class="w-full border rounded-xl p-3">{{ old('instructions', $configuration->instructions) }}</textarea></label>
        <div class="orbit-form-grid">
        <label>{{ __('درجة تنوع الإجابة') }}<input name="temperature" type="number" step="0.05" min="0" max="1" value="{{ $configuration->temperature }}" required class="border rounded-xl p-3"></label>
        <label>{{ __('الحد الأقصى لطول الإجابة') }}<input name="max_tokens" type="number" min="256" max="4096" value="{{ $configuration->max_tokens }}" required class="border rounded-xl p-3"></label>
        </div>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>
    </form>
    <form action="{{ route('admin.ai.knowledge.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl border p-6 space-y-3">
        @csrf
        <h2 class="orbit-section-title font-bold text-xl">{{ __('إضافة معلومات للبوت') }}</h2>
        <input name="title" required placeholder="{{ __('العنوان') }}" class="w-full border rounded-xl p-3">
        <textarea name="content" rows="5" placeholder="{{ __('معلومات الخدمات والأسئلة المتكررة') }}" class="w-full border rounded-xl p-3"></textarea>
        <label>{{ __('ملف نصي اختياري') }}<input name="file" type="file" accept=".txt,.md"></label>
        <label><input name="is_active" type="checkbox" checked> {{ __('مفعل') }}</label>
        <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('إضافة') }}</button>
    </form>
    @foreach($entries as $entry)
        <article class="bg-white rounded-2xl border p-6 space-y-3">
            <form action="{{ route('admin.ai.knowledge.update', $entry) }}" method="POST" class="space-y-3">
                @csrf @method('PUT')
                <input name="title" value="{{ $entry->title }}" required class="w-full border p-3 rounded-xl">
                <textarea name="content" rows="5" required class="w-full border p-3 rounded-xl">{{ $entry->content }}</textarea>
                <label><input name="is_active" type="checkbox" @checked($entry->is_active)> {{ __('مفعل') }}</label>
                <button class="border p-3 rounded-xl">{{ __('حفظ') }}</button>
            </form>
            <form action="{{ route('admin.ai.knowledge.destroy', $entry) }}" method="POST" onsubmit="return confirm(@js(__('هل أنت متأكد من الحذف؟')))">@csrf @method('DELETE')<button class="text-rose-600">{{ __('حذف') }}</button></form>
        </article>
    @endforeach
    {{ $entries->links() }}
    <section class="bg-white border rounded-2xl p-6 space-y-3">
    <h2 class="orbit-section-title font-bold">{{ __('سجل تحديث التعليمات') }}</h2>
    @foreach($revisions as $revision)<p class="orbit-record">#{{ $revision->id }} · {{ $revision->created_at }} · {{ __('رقم المدير') }} {{ $revision->user_id }}</p>@endforeach
    </section>
</div>
</div>
@endsection
