@extends('layouts.admin')

@section('title', __('محادثة طلب استبدال XP'))
@section('breadcrumb', 'طلبات استبدال XP / ' . $redemptionRequest->reference)

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.xp-redemptions.index') }}" class="text-xs font-black text-orange-600">{{ __('← العودة للطلبات') }}</a>
            <h1 class="text-2xl font-black text-slate-900 mt-2">{{ $redemptionRequest->title ?: $redemptionRequest->service_name_snapshot }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ $redemptionRequest->reference }} · {{ $redemptionRequest->user->name ?? 'طالب محذوف' }} · {{ $redemptionRequest->xp_cost_snapshot }} XP</p>
        </div>
        <form action="{{ route('admin.xp-redemptions.update-status', $redemptionRequest) }}" method="POST" class="flex flex-wrap items-center gap-2 bg-white border border-slate-100 rounded-2xl p-3 shadow-sm">
            @csrf @method('PATCH')
            <select name="status" class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-black">
                @foreach(['pending'=>'قيد الانتظار','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل','rejected'=>'مرفوض'] as $value => $label)
                    <option value="{{ $value }}" @selected($redemptionRequest->status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <input name="admin_notes" value="{{ $redemptionRequest->admin_notes }}" placeholder="{{ __('ملاحظة الحالة (اختياري)') }}" class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold min-w-64">
            <button class="bg-orange-600 text-white px-5 py-2.5 rounded-xl text-xs font-black" onclick="return this.form.status.value !== 'completed' || confirm('عند الإكمال ستحذف جميع الملفات المرفقة نهائياً لتوفير مساحة التخزين. متابعة؟')">{{ __('حفظ الحالة') }}</button>
        </form>
    </div>

    @if(session('success'))<div class="p-4 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-2xl text-sm font-bold">{{ __(session('success')) }}</div>@endif
    @if(session('error'))<div class="p-4 bg-rose-50 text-rose-700 border border-rose-100 rounded-2xl text-sm font-bold">{{ __(session('error')) }}</div>@endif

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_300px] gap-6">
        <section class="bg-white rounded-[2rem] border border-slate-100 shadow-sm min-h-[65vh] flex flex-col overflow-hidden">
            <div class="flex-1 p-6 md:p-8 space-y-4 overflow-y-auto">
                @forelse($redemptionRequest->messages as $message)
                    @php $fromAdmin = $message->sender_type === 'admin'; @endphp
                    <div class="flex flex-col {{ $fromAdmin ? 'items-end' : 'items-start' }}">
                        <div class="max-w-[75%] rounded-2xl px-5 py-3 {{ $fromAdmin ? 'bg-orange-600 text-white rounded-br-sm' : 'bg-slate-100 text-slate-800 rounded-bl-sm' }}">
                            @if($message->message_text)<p class="text-sm font-bold whitespace-pre-wrap leading-7">{{ $message->message_text }}</p>@endif
                            @if($message->file_path)
                                <div class="flex flex-wrap items-center gap-3 mt-2">
                                    <a href="{{ URL::temporarySignedRoute('xp-attachments.download', now()->addMinutes(10), ['message' => $message->id]) }}" target="_blank" download class="text-xs font-black underline">{{ __('تنزيل الملف المرفق') }}</a>
                                    <form action="{{ route('admin.xp-redemptions.messages.destroy', $message) }}" method="POST" onsubmit="return confirm('حذف هذا الملف والرسالة نهائياً؟')">@csrf @method('DELETE')<button class="text-xs font-black text-rose-200 underline">{{ __('حذف') }}</button></form>
                                </div>
                            @endif
                        </div>
                        <span class="text-[10px] text-slate-400 font-bold mt-1">{{ $fromAdmin ? 'الإدارة' : ($message->sender->name ?? 'الطالب') }} · {{ $message->created_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="h-full flex items-center justify-center text-slate-400 text-sm font-bold">{{ __('لا توجد رسائل بعد.') }}</div>
                @endforelse
            </div>

            @if($redemptionRequest->status !== 'completed')
            <form action="{{ route('admin.xp-redemptions.messages.store', $redemptionRequest) }}" method="POST" enctype="multipart/form-data" class="p-5 border-t border-slate-100 bg-slate-50/60 space-y-3">
                @csrf
                <textarea name="message_text" rows="3" placeholder="{{ __('اكتب رسالتك للطالب...') }}" class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-3 text-sm font-bold"></textarea>
                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="file" name="file" class="flex-1 bg-white border border-slate-200 rounded-xl p-2 text-xs font-bold">
                    <button class="bg-orange-600 text-white px-7 py-3 rounded-xl text-xs font-black">{{ __('إرسال') }}</button>
                </div>
            </form>
            @else
                <div class="p-5 border-t border-emerald-100 bg-emerald-50 text-emerald-700 text-xs font-black">{{ __('الطلب مكتمل وتم حذف مرفقاته من التخزين.') }}</div>
            @endif
        </section>

        <aside class="space-y-4">
            <form action="{{ route('admin.xp-redemptions.title', $redemptionRequest) }}" method="POST" class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm space-y-3">
                @csrf @method('PATCH')
                <label class="block text-xs font-black text-slate-500">{{ __('اسم المحادثة') }}</label>
                <input name="title" value="{{ $redemptionRequest->title }}" placeholder="{{ __('اسم مخصص للطلب') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-xs font-bold">
                <button class="w-full bg-slate-900 text-white py-2.5 rounded-xl text-xs font-black">{{ __('حفظ الاسم') }}</button>
            </form>
            <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm">
                <h2 class="text-xs font-black text-slate-500 mb-2">{{ __('ملاحظات الطالب') }}</h2>
                <p class="text-sm font-bold text-slate-700 whitespace-pre-wrap leading-7">{{ $redemptionRequest->student_notes ?: 'لا توجد ملاحظات.' }}</p>
            </div>
        </aside>
    </div>
</div>
@endsection
