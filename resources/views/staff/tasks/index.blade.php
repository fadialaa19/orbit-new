@extends('layouts.staff')

@section('title', 'مهامي')
@section('breadcrumb', 'مهامي')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <h1 class="text-xl font-black text-slate-800">مهامي</h1>

    @php
        $statusMap = [
            'pending' => ['bg-slate-100 text-slate-600', 'لم يبدأ'],
            'in_progress' => ['bg-blue-100 text-blue-700', 'قيد التنفيذ'],
            'submitted' => ['bg-amber-100 text-amber-700', 'بانتظار المراجعة'],
            'approved' => ['bg-emerald-100 text-emerald-700', 'مُعتمدة'],
        ];
        $priorityMap = [
            'low' => ['bg-slate-300', 'منخفضة'],
            'medium' => ['bg-blue-400', 'متوسطة'],
            'high' => ['bg-amber-500', 'عالية'],
            'urgent' => ['bg-rose-500', 'عاجلة'],
        ];
    @endphp

    @if($tasks->isEmpty())
        <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-12 text-center">
            <span class="text-5xl block mb-4">🎉</span>
            <p class="text-slate-400 font-bold">لا توجد مهام مُسندة إليك حالياً</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($tasks as $task)
                @php
                    $st = $statusMap[$task->status] ?? $statusMap['pending'];
                    $pr = $priorityMap[$task->priority] ?? $priorityMap['medium'];
                @endphp
                <a href="{{ route('staff.tasks.show', $task) }}" class="bg-white rounded-[1.75rem] border border-slate-100 shadow-sm p-6 hover:shadow-md transition block relative overflow-hidden">
                    @if($task->is_late)
                        <span class="absolute top-0 left-0 bg-rose-500 text-white text-[10px] font-black px-3 py-1 rounded-bl-2xl">متأخرة ⏰</span>
                    @endif
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-2.5 h-2.5 rounded-full {{ $pr[0] }}"></span>
                        <span class="text-[10px] font-black text-slate-400 uppercase">{{ $pr[1] }}</span>
                    </div>
                    <h3 class="font-black text-slate-800 mb-2">{{ $task->title }}</h3>
                    @if($task->description)
                        <p class="text-xs text-slate-500 font-bold line-clamp-2 mb-4">{{ $task->description }}</p>
                    @endif
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black px-2.5 py-1 rounded-lg {{ $st[0] }}">{{ $st[1] }}</span>
                        <span class="text-[10px] text-slate-400 font-bold">الموعد: {{ $task->deadline_at->format('Y-m-d H:i') }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
