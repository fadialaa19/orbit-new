@extends('layouts.staff')

@section('title', __('الاجتماعات'))
@section('breadcrumb', __('الاجتماعات'))

@section('content')
@php $staffMember = auth()->guard('staff')->user(); @endphp
<div class="max-w-4xl mx-auto space-y-6" x-data="{ createModal: false }">
    <style>[x-cloak] { display: none !important; }</style>

    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <h1 class="text-xl font-black text-slate-800">{{ __('الاجتماعات') }}</h1>
        @if($staffMember->isManager())
        <button @click="createModal = true" class="bg-gold-600 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-gold-700 transition shadow-lg shadow-gold-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            {{ __('جدولة اجتماع جديد') }}
        </button>
        @endif
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm font-bold px-5 py-3 rounded-2xl">{{ __(session('success')) }}</div>
    @endif

    <div class="space-y-3">
        <h2 class="text-xs font-black text-slate-400 uppercase tracking-widest px-1">{{ __('القادمة') }}</h2>
        @if($upcoming->isEmpty())
            <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-10 text-center text-slate-400 font-bold text-sm">{{ __('لا توجد اجتماعات قادمة') }}</div>
        @else
            @foreach($upcoming as $meeting)
            <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="flex-1 min-w-0">
                    <p class="font-black text-slate-900 text-sm">{{ $meeting->title }}</p>
                    @if($meeting->description)
                        <p class="text-xs text-slate-500 font-bold mt-1">{{ $meeting->description }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-3 mt-2 text-[11px] font-bold text-slate-400">
                        <span>📅 {{ $meeting->scheduled_at->format('Y-m-d H:i') }}</span>
                        <span>{{ __('بواسطة') }} {{ $meeting->creator->name }}</span>
                        <span>{{ $meeting->attendees->count() }} {{ __('مدعو') }}</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ $meeting->meet_url }}" target="_blank" rel="noopener" class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white px-4 py-2.5 rounded-2xl font-black text-xs transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        <span>{{ __('انضمام') }}</span>
                    </a>
                    @if($meeting->created_by === $staffMember->id)
                    <form method="POST" action="{{ route('staff.meetings.destroy', $meeting) }}" onsubmit="return confirm('إلغاء الاجتماع وإشعار المدعوين؟')">
                        @csrf @method('DELETE')
                        <button type="submit" class="p-2.5 text-slate-300 hover:text-rose-500 transition" title="{{ __('إلغاء الاجتماع') }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        @endif
    </div>

    @if($past->isNotEmpty())
    <div class="space-y-3">
        <h2 class="text-xs font-black text-slate-400 uppercase tracking-widest px-1">{{ __('السابقة') }}</h2>
        @foreach($past as $meeting)
        <div class="bg-slate-50 rounded-[2rem] border border-slate-100 p-5 flex items-center justify-between gap-4 opacity-70">
            <div class="min-w-0">
                <p class="font-black text-slate-700 text-sm {{ $meeting->is_cancelled ? 'line-through' : '' }}">{{ $meeting->title }}</p>
                <div class="flex flex-wrap items-center gap-3 mt-1 text-[11px] font-bold text-slate-400">
                    <span>📅 {{ $meeting->scheduled_at->format('Y-m-d H:i') }}</span>
                    @if($meeting->is_cancelled)
                        <span class="text-rose-400">{{ __('ملغى') }}</span>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    @if($staffMember->isManager())
    {{-- مودال جدولة اجتماع جديد --}}
    <div x-show="createModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="createModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
            <div x-show="createModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100" class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">{{ __('جدولة اجتماع جديد') }}</h3>
                    <button @click="createModal = false" class="p-2 hover:bg-slate-50 rounded-xl transition">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <form action="{{ route('staff.meetings.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('عنوان الاجتماع') }}</label>
                        <input type="text" name="title" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('الوصف (اختياري)') }}</label>
                        <textarea name="description" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('التاريخ والوقت') }}</label>
                        <input type="datetime-local" name="scheduled_at" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رابط الاجتماع') }}</label>
                        <div class="flex items-center gap-2 mb-2">
                            <a href="https://meet.google.com/new" target="_blank" rel="noopener" class="flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 px-3 py-1.5 rounded-lg font-black text-[11px] transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                <span>{{ __('افتح Google Meet لإنشاء رابط') }}</span>
                            </a>
                        </div>
                        <input type="text" name="meet_url" required dir="ltr" placeholder="https://meet.google.com/xxx-xxxx-xxx" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:border-gold-500 focus:bg-white outline-none transition">
                        <p class="text-[10px] text-slate-400 mt-1">{{ __('افتح الرابط اللي فوق، انسخ الرابط اللي يطلعلك، وألصقه هون - عشان يكون رابط حقيقي شغّال') }}</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('المدعوون') }}</label>
                        <div class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto bg-slate-50 border-2 border-slate-100 rounded-xl p-3">
                            @foreach($members as $m)
                                <label class="flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="attendees[]" value="{{ $m->id }}" class="rounded text-gold-600">
                                    <span>{{ $m->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('جدولة الاجتماع وإرسال الدعوات') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
