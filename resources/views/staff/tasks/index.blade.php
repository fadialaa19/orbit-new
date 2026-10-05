@extends('layouts.staff')

@section('title', __('مهامي'))
@section('breadcrumb', __('مهامي'))

@section('content')
<div class="max-w-full mx-auto space-y-5">
    <div>
        <h1 class="text-xl font-black text-slate-800">{{ __('مهامي') }}</h1>
        <p class="text-[11px] text-slate-400 font-bold mt-1">{{ __('💡 اسحب البطاقة لعمود ثانٍ لتغيير حالتها، أو رتّبها داخل نفس العمود') }}</p>
    </div>

    @php
        $columnsConfig = [
            'pending' => ['label' => 'قيد الانتظار', 'icon' => '📋', 'accent' => 'slate'],
            'in_progress' => ['label' => 'جاري العمل', 'icon' => '🔨', 'accent' => 'blue'],
            'submitted' => ['label' => 'مراجعة', 'icon' => '👀', 'accent' => 'amber'],
            'approved' => ['label' => 'مكتملة', 'icon' => '✅', 'accent' => 'emerald'],
        ];
        $priorityMap = [
            'low' => ['bg-slate-300', 'منخفضة'],
            'medium' => ['bg-blue-400', 'متوسطة'],
            'high' => ['bg-amber-500', 'عالية'],
            'urgent' => ['bg-rose-500', 'عاجلة'],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" id="kanban-board">
        @foreach($columnsConfig as $statusKey => $col)
        <div class="bg-slate-50/70 rounded-[1.75rem] border border-slate-100 flex flex-col min-h-[200px]">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                <span class="text-xs font-black text-slate-700 flex items-center gap-2">{{ $col['icon'] }} {{ $col['label'] }}</span>
                <span class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-white text-slate-400 border border-slate-100">{{ $columns[$statusKey]->count() }}</span>
            </div>
            <div class="kanban-column flex-1 p-3 space-y-3 min-h-[120px]" data-status="{{ $statusKey }}">
                @forelse($columns[$statusKey] as $task)
                    @php $pr = $priorityMap[$task->priority] ?? $priorityMap['medium']; @endphp
                    <div class="kanban-card bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition relative overflow-hidden {{ $statusKey !== 'approved' ? 'cursor-move' : '' }}"
                         data-task-id="{{ $task->id }}"
                         {{ $statusKey !== 'approved' ? 'draggable=true' : '' }}>
                        <a href="{{ route('staff.tasks.show', $task) }}" class="block p-4">
                            @if($task->is_late)
                                <span class="absolute top-0 left-0 bg-rose-500 text-white text-[9px] font-black px-2.5 py-0.5 rounded-bl-xl">{{ __('متأخرة ⏰') }}</span>
                            @endif
                            <div class="flex items-center gap-2 mb-2">
                                <span class="w-2 h-2 rounded-full {{ $pr[0] }}"></span>
                                <span class="text-[9px] font-black text-slate-400 uppercase">{{ $pr[1] }}</span>
                            </div>
                            <h3 class="font-black text-slate-800 text-sm mb-1.5">{{ $task->title }}</h3>
                            @if($task->description)
                                <p class="text-[11px] text-slate-500 font-bold line-clamp-2 mb-3">{{ $task->description }}</p>
                            @endif
                            <p class="text-[10px] text-slate-400 font-bold">{{ __('الموعد:') }} {{ $task->deadline_at->format('Y-m-d H:i') }}</p>
                        </a>
                    </div>
                @empty
                    <p class="text-[10px] text-slate-300 font-bold text-center py-6">{{ __('لا توجد مهام') }}</p>
                @endforelse
            </div>
        </div>
        @endforeach
    </div>
</div>

<script>
(function () {
    const board = document.getElementById('kanban-board');
    let draggedCard = null;
    let sourceStatus = null;

    board.addEventListener('dragstart', (e) => {
        const card = e.target.closest('.kanban-card');
        if (!card) return;
        draggedCard = card;
        sourceStatus = card.closest('.kanban-column').dataset.status;
        e.dataTransfer.effectAllowed = 'move';
        setTimeout(() => card.classList.add('opacity-40'), 0);
    });

    board.addEventListener('dragend', () => {
        if (draggedCard) draggedCard.classList.remove('opacity-40');
        draggedCard = null;
        sourceStatus = null;
    });

    board.querySelectorAll('.kanban-column').forEach((column) => {
        column.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (!draggedCard) return;
            const targetStatus = column.dataset.status;
            if (targetStatus === 'approved' && sourceStatus !== 'approved') return;

            const afterEl = getDragAfterElement(column, e.clientY);
            if (afterEl == null) {
                column.appendChild(draggedCard);
            } else {
                column.insertBefore(draggedCard, afterEl);
            }
        });

        column.addEventListener('drop', async (e) => {
            e.preventDefault();
            if (!draggedCard) return;
            const targetStatus = column.dataset.status;

            if (targetStatus === 'approved' && sourceStatus !== 'approved') {
                alert('اعتماد المهمة يتم من قبل المدير فقط، ما بتقدر تنقلها هون.');
                location.reload();
                return;
            }

            const taskId = draggedCard.dataset.taskId;

            if (targetStatus !== sourceStatus) {
                try {
                    const res = await fetch(`/staff/tasks/${taskId}/move`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ status: targetStatus }),
                    });
                    if (!res.ok) throw new Error('move failed');
                    updateColumnCounts();
                } catch (err) {
                    console.error(err);
                    location.reload();
                    return;
                }
            }

            const order = Array.from(column.querySelectorAll('.kanban-card')).map(el => el.dataset.taskId);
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
            } catch (err) { console.error('Reorder error', err); }
        });
    });

    function getDragAfterElement(column, y) {
        const cards = [...column.querySelectorAll('.kanban-card:not(.opacity-40)')];
        return cards.reduce((closest, card) => {
            const box = card.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset, element: card };
            }
            return closest;
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    function updateColumnCounts() {
        document.querySelectorAll('.kanban-column').forEach((column) => {
            const countEl = column.previousElementSibling.querySelector('span:last-child');
            countEl.textContent = column.querySelectorAll('.kanban-card').length;
        });
    }
})();
</script>
@endsection
