@extends('layouts.admin')

@section('title', $ticket->title ?: 'تذكرة خدمات')
@section('breadcrumb', 'تذاكر الخدمات / ' . $ticket->reference)

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.service-tickets.index') }}" class="text-xs font-black text-orange-600">← العودة إلى التذاكر</a>
            <h1 class="text-2xl font-black text-slate-900 mt-2">{{ $ticket->title ?: 'تذكرة خدمة ' . $ticket->reference }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ $ticket->reference }} · الطالب #{{ $ticket->student_site_id }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($ticket->status === 'submitted')
                <form action="{{ route('admin.service-tickets.approve', $ticket) }}" method="POST">@csrf<button class="bg-emerald-600 text-white px-5 py-3 rounded-xl text-xs font-black">اعتماد كمكتملة</button></form>
                <form action="{{ route('admin.service-tickets.reject', $ticket) }}" method="POST" class="flex gap-2">@csrf<input name="admin_notes" placeholder="سبب الإرجاع" class="border border-slate-200 rounded-xl px-3 text-xs font-bold"><button class="bg-rose-600 text-white px-5 py-3 rounded-xl text-xs font-black">إرجاع للعمل</button></form>
            @endif
        </div>
    </div>

    @if(session('success'))<div class="p-4 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl text-sm font-bold">{{ session('success') }}</div>@endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 bg-white rounded-[2rem] border border-slate-100 shadow-sm p-7 space-y-7">
            <div>
                <h2 class="text-xs font-black text-slate-400 mb-3">ملاحظات التذكرة</h2>
                <p class="text-sm font-bold text-slate-700 whitespace-pre-wrap leading-8">{{ $ticket->admin_notes ?: 'لا توجد ملاحظات.' }}</p>
            </div>
            @if($ticket->submission_note)
            <div class="bg-orange-50 border border-orange-100 rounded-2xl p-5">
                <h2 class="text-xs font-black text-orange-700 mb-2">ملاحظة الموظف عند التسليم</h2>
                <p class="text-sm font-bold text-orange-900 whitespace-pre-wrap leading-8">{{ $ticket->submission_note }}</p>
            </div>
            @endif
            <div>
                <h2 class="text-xs font-black text-slate-400 mb-3">الملفات والروابط</h2>
                <div class="flex flex-wrap gap-3">
                    @if($ticket->student_data_path)<a href="{{ Storage::disk('public')->url($ticket->student_data_path) }}" target="_blank" download class="px-4 py-3 bg-slate-100 text-slate-700 rounded-xl text-xs font-black">تنزيل بيانات الطالب</a>@endif
                    @if($ticket->extra_link)<a href="{{ $ticket->extra_link }}" target="_blank" class="px-4 py-3 bg-slate-100 text-slate-700 rounded-xl text-xs font-black">فتح الرابط الإضافي</a>@endif
                    @foreach($ticket->deliverable_paths ?? [] as $index => $path)<a href="{{ Storage::disk('public')->url($path) }}" target="_blank" download class="px-4 py-3 bg-emerald-50 text-emerald-700 rounded-xl text-xs font-black">تنزيل ملف التسليم {{ $index + 1 }}</a>@endforeach
                    @if(!$ticket->student_data_path && !$ticket->extra_link && empty($ticket->deliverable_paths))<span class="text-sm text-slate-400 font-bold">لا توجد مرفقات.</span>@endif
                </div>
            </div>
        </section>

        <aside class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-6 space-y-5 h-fit">
            <div><span class="text-[10px] font-black text-slate-400 block">الحالة</span><span class="text-sm font-black text-slate-800">{{ $ticket->status }}</span></div>
            <div><span class="text-[10px] font-black text-slate-400 block">الموظف المسؤول</span><span class="text-sm font-black text-slate-800">{{ $ticket->claimant->name ?? 'غير معيّن' }}</span></div>
            <div><span class="text-[10px] font-black text-slate-400 block">الموعد النهائي</span><span class="text-sm font-black {{ $ticket->deadline_at?->isPast() ? 'text-rose-600' : 'text-slate-800' }}">{{ $ticket->deadline_at?->format('Y-m-d H:i') ?: 'غير محدد' }}</span></div>
            <div><span class="text-[10px] font-black text-slate-400 block">سعر الخدمة</span><span class="text-sm font-black text-slate-800">{{ $ticket->service_price ? number_format($ticket->service_price) . ' شيكل' : 'غير محدد' }}</span></div>
        </aside>
    </div>
</div>
@endsection
