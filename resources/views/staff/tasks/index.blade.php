@extends('layouts.staff')

@section('title', 'مهامي')
@section('breadcrumb', 'مهامي')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center justify-between flex-wrap gap-3">
        <h1 class="text-xl font-black text-slate-800">{{ $archive ? 'أرشيف مهامي المنجزة' : 'مهامي' }}</h1>
        <div class="flex items-center gap-2 bg-white border border-slate-100 rounded-2xl p-1.5">
            <a href="{{ route('staff.tasks.index') }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ !$archive ? 'bg-gold-100 text-gold-600' : 'text-slate-400 hover:text-slate-600' }}">النشطة</a>
            <a href="{{ route('staff.tasks.index', ['archive' => 1]) }}" class="px-4 py-2 rounded-xl text-xs font-black transition {{ $archive ? 'bg-gold-100 text-gold-600' : 'text-slate-400 hover:text-slate-600' }}">📁 الأرشيف</a>
        </div>
    </div>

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
            <span class="text-5xl block mb-4">{{ $archive ? '📁' : '🎉' }}</span>
            <p class="text-slate-400 font-bold">{{ $archive ? 'لا توجد مهام مؤرشفة بعد' : 'لا توجد مهام مُسندة إليك حالياً' }}</p>
        </div>
    @else
        @if(!$archive)
            <p class="text-[11px] text-slate-400 font-bold -mt-2">💡 اسحب البطاقات لترتيب أولوياتك الشخصية</p>
        @endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-data="taskReorder()">
            @foreach($tasks as $task)
                @php
                    $st = $statusMap[$task->status] ?? $statusMap['pending'];
                    $pr = $priorityMap[$task->priority] ?? $priorityMap['medium'];
                @endphp
                <div class="bg-white rounded-[1.75rem] border border-slate-100 shadow-sm hover:shadow-md transition relative overflow-hidden {{ !$archive ? 'cursor-move' : '' }}"
                     @if(!$archive) draggable="true" data-task-id="{{ $task->id }}"
                     @dragstart="dragStart($event)" @dragover.prevent @drop="drop($event)" @endif>
                    <a href="{{ route('staff.tasks.show', $task) }}" class="block p-6">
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
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
function taskReorder() {
    return {
        draggedId: null,

        dragStart(e) {
            this.draggedId = e.currentTarget.dataset.taskId;
            e.dataTransfer.effectAllowed = 'move';
        },

        drop(e) {
            const target = e.currentTarget;
            const targetId = target.dataset.taskId;
            if (!this.draggedId || targetId === this.draggedId) return;

            const container = target.parentElement;
            const draggedEl = container.querySelector(`[data-task-id="${this.draggedId}"]`);
            const targetIndex = Array.from(container.children).indexOf(target);
            container.removeChild(draggedEl);
            container.insertBefore(draggedEl, container.children[targetIndex]);

            const order = Array.from(container.children).map(el => el.dataset.taskId);
            this.persistOrder(order);
        },

        async persistOrder(order) {
            try {
                await fetch('{{ route('staff.tasks.reorder') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ order }),
                });
            } catch (e) { console.error('Reorder error', e); }
        },
    };
}
</script>
@endsection
