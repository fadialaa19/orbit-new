@extends('layouts.staff')

@section('title', __('الطلبات المتوفرة حالياً'))
@section('breadcrumb', __('تذاكر الخدمات'))

@section('content')
<div class="max-w-full mx-auto space-y-5">
    <div>
        <h1 class="text-xl font-black text-slate-800">{{ __('الطلبات المتوفرة حالياً') }}</h1>
        <p class="text-[11px] text-slate-400 font-bold mt-1">
            @if($member->isMonitor())
                {{ __('🔍 وضع المراقبة - تقدر تشوف بس ما تقدر تطالب بتذاكر') }}
            @else
                {{ __('💡 تقدر تمسك تذكرة وحدة بس بنفس الوقت - سلّمها أو رجّعها قبل ما تاخد وحدة جديدة') }}
            @endif
        </p>
    </div>

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" class="p-4 bg-emerald-500 text-white rounded-2xl text-sm font-bold">✅ {{ __(session('success')) }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-100 text-rose-600 rounded-2xl text-sm font-bold">⚠️ {{ __(session('error')) }}</div>
    @endif

    @if($myActiveTicket)
    <div class="p-4 bg-navy-900 text-white rounded-2xl text-xs font-bold flex items-center justify-between gap-3">
        <span>{{ __('🎫 عندك تذكرة شغالة عليها حالياً:') }} {{ $myActiveTicket->reference }} {{ __('- طالب #') }}{{ $myActiveTicket->student_site_id }} ({{ $myActiveTicket->status === 'submitted' ? 'بانتظار الاعتماد' : 'قيد العمل' }})</span>
    </div>
    @endif

    @php
        $columnsConfig = [
            'pending' => ['label' => 'قيد الانتظار', 'icon' => '📋', 'accent' => 'slate'],
            'claimed' => ['label' => 'جاري العمل', 'icon' => '🔨', 'accent' => 'blue'],
            'submitted' => ['label' => 'مراجعة', 'icon' => '👀', 'accent' => 'amber'],
            'completed' => ['label' => 'مكتملة', 'icon' => '✅', 'accent' => 'emerald'],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($columnsConfig as $statusKey => $col)
        <div class="bg-slate-50/70 rounded-[1.75rem] border border-slate-100 flex flex-col min-h-[200px]">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                <span class="text-xs font-black text-slate-700 flex items-center gap-2">{{ $col['icon'] }} {{ $col['label'] }}</span>
                <span class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-white text-slate-400 border border-slate-100">{{ $columns[$statusKey]->count() }}</span>
            </div>
            <div class="flex-1 p-3 space-y-3 min-h-[120px]">
                @forelse($columns[$statusKey] as $ticket)
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition p-4"
                         x-data="{ submitOpen: false }">
                        <a href="{{ route('staff.tickets.show', $ticket) }}" class="text-[10px] text-gold-600 font-black mb-0.5 hover:underline">🎫 {{ $ticket->reference }} {{ __('— عرض كامل') }}</a>
                        <p class="font-black text-slate-800 text-sm mt-1">{{ $ticket->title }}</p>
                        @if($ticket->deadline_at)<p class="text-[10px] font-bold {{ $ticket->deadline_at->isPast() && $ticket->status !== 'completed' ? 'text-rose-600' : 'text-slate-400' }}">⏰ {{ $ticket->deadline_at->format('Y-m-d H:i') }}</p>@endif
                        <p class="font-black text-slate-800 text-sm mb-1">{{ __('طالب #') }}{{ $ticket->student_site_id }}</p>
                        @if($ticket->service_price)
                            <p class="text-[11px] text-gold-600 font-black mb-1">💰 {{ $ticket->service_price }} {{ __('شيكل') }}</p>
                        @endif
                        @if($ticket->claimant)
                            <p class="text-[10px] text-slate-400 font-bold mb-2">👤 {{ $ticket->claimant->name }}</p>
                        @endif
                        <div class="flex flex-wrap gap-1.5 mb-3">
                            @if($ticket->student_data_path)
                                <a href="{{ Storage::disk('public')->url($ticket->student_data_path) }}" target="_blank" class="text-[9px] font-black bg-slate-100 text-slate-500 px-2 py-1 rounded-lg hover:bg-slate-200 transition">{{ __('📎 بيانات الطالب') }}</a>
                            @endif
                            @if($ticket->extra_link)
                                <a href="{{ $ticket->extra_link }}" target="_blank" class="text-[9px] font-black bg-slate-100 text-slate-500 px-2 py-1 rounded-lg hover:bg-slate-200 transition">{{ __('🔗 رابط إضافي') }}</a>
                            @endif
                        </div>
                        @if($ticket->admin_notes)
                            <p class="text-[10px] text-slate-500 font-bold mb-3 leading-relaxed whitespace-pre-wrap">{{ $ticket->admin_notes }}</p>
                        @endif

                        @if($statusKey === 'pending' && $member->canClaimTickets() && !$myActiveTicket)
                            <form action="{{ route('staff.tickets.claim', $ticket) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full bg-gold-600 text-white py-2 rounded-xl font-black text-xs hover:bg-gold-700 transition">{{ __('أخذ هذه التذكرة') }}</button>
                            </form>
                        @endif

                        @if($statusKey === 'claimed' && $ticket->claimed_by === $member->id)
                            <div class="space-y-2">
                                <button type="button" @click="submitOpen = !submitOpen" class="w-full bg-emerald-600 text-white py-2 rounded-xl font-black text-xs hover:bg-emerald-700 transition">{{ __('تسليم الملفات') }}</button>
                                <form action="{{ route('staff.tickets.release', $ticket) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full bg-slate-100 text-slate-500 py-2 rounded-xl font-black text-xs hover:bg-slate-200 transition" onclick="return confirm('متأكد بدك ترجّع التذكرة لمجموعة الطلبات المتاحة؟')">{{ __('إرجاع التذكرة') }}</button>
                                </form>
                                <form x-show="submitOpen" x-cloak action="{{ route('staff.tickets.submit', $ticket) }}" method="POST" enctype="multipart/form-data" class="space-y-2 pt-2 border-t border-slate-100">
                                    @csrf
                                    <textarea name="submission_note" rows="3" placeholder="{{ __('ملاحظات التسليم') }}" class="w-full bg-slate-50 border border-slate-100 rounded-xl p-2 text-xs font-bold whitespace-pre-wrap"></textarea>
                                    <input type="file" name="deliverables[]" multiple required class="w-full text-[10px] font-bold">
                                    <button type="submit" class="w-full bg-navy-900 text-white py-2 rounded-xl font-black text-xs hover:bg-navy-800 transition">{{ __('تأكيد التسليم') }}</button>
                                </form>
                            </div>
                        @endif

                        @if($statusKey === 'submitted')
                            <p class="text-[10px] text-amber-600 font-black">{{ __('⏳ بانتظار اعتماد الإدارة') }}</p>
                        @endif

                        @if($statusKey === 'completed' && $ticket->deliverable_paths)
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($ticket->deliverable_paths as $i => $path)
                                    <a href="{{ Storage::disk('public')->url($path) }}" target="_blank" class="text-[9px] font-black bg-emerald-50 text-emerald-600 px-2 py-1 rounded-lg hover:bg-emerald-100 transition">{{ __('📄 ملف') }} {{ $i + 1 }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-[10px] text-slate-300 font-bold text-center py-6">{{ __('لا توجد تذاكر') }}</p>
                @endforelse
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
