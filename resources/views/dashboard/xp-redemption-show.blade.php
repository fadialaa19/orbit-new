@extends('layouts.dashboard')

@section('title', __('طلب استبدال النقاط'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
    <div>
        <a href="{{ route('dashboard.xp') }}" class="text-xs font-black text-orange-600">{{ __('العودة إلى نقاط XP') }} ←</a>
        <h1 class="text-2xl font-black text-slate-900 dark:text-white mt-2">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($redemptionRequest->title ?: $redemptionRequest->service_name_snapshot) : ($redemptionRequest->title ?: $redemptionRequest->service_name_snapshot) }}</h1>
        <p class="text-xs font-bold text-slate-400 mt-1">{{ $redemptionRequest->reference }} · {{ $redemptionRequest->xp_cost_snapshot }} XP</p>
    </div>

    @if(session('success'))<div class="p-4 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-2xl text-sm font-bold">{{ __(session('success')) }}</div>@endif
    @if(session('error'))<div class="p-4 bg-rose-50 text-rose-700 border border-rose-100 rounded-2xl text-sm font-bold">{{ __(session('error')) }}</div>@endif

    <section class="bg-white dark:bg-navy-800 rounded-[2rem] border border-slate-100 dark:border-navy-700 shadow-sm min-h-[70vh] flex flex-col overflow-hidden">
        <div class="p-5 border-b border-slate-100 dark:border-navy-700 flex items-center justify-between">
            <span class="text-xs font-black text-slate-500 dark:text-navy-200">{{ __('المحادثة مع فريق Orbit') }}</span>
            <span class="px-3 py-1 rounded-full text-[10px] font-black bg-orange-50 text-orange-700">{{ $redemptionRequest->status }}</span>
        </div>
        <div class="flex-1 p-6 md:p-8 space-y-4 overflow-y-auto">
            @forelse($redemptionRequest->messages as $message)
                @php $fromStudent = $message->sender_type === 'user'; @endphp
                <div class="flex flex-col {{ $fromStudent ? 'items-end' : 'items-start' }}">
                    <div class="max-w-[75%] rounded-2xl px-5 py-3 {{ $fromStudent ? 'bg-orange-600 text-white rounded-br-sm' : 'bg-slate-100 dark:bg-navy-900 text-slate-800 dark:text-white rounded-bl-sm' }}">
                        @if($message->message_text)<p class="text-sm font-bold whitespace-pre-wrap leading-7">{{ $message->message_text }}</p>@endif
                        @if($message->file_path)<a href="{{ URL::temporarySignedRoute('xp-attachments.download', now()->addMinutes(10), ['message' => $message->id]) }}" target="_blank" download class="inline-block mt-2 text-xs font-black underline">{{ __('تنزيل الملف المرفق') }}</a>@endif
                    </div>
                    <span class="text-[10px] text-slate-400 font-bold mt-1">{{ $fromStudent ? __('أنت') : __('فريق Orbit') }} · {{ $message->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <div class="h-full flex items-center justify-center text-slate-400 text-sm font-bold">{{ __('لا توجد رسائل بعد.') }}</div>
            @endforelse
        </div>

        @if($redemptionRequest->status !== 'completed')
        <form action="{{ route('dashboard.xp-redemptions.messages.store', $redemptionRequest) }}" method="POST" enctype="multipart/form-data" class="p-5 border-t border-slate-100 dark:border-navy-700 bg-slate-50/60 dark:bg-navy-900/40 space-y-3">
            @csrf
            <textarea name="message_text" rows="3" placeholder="{{ __('اكتب رسالتك...') }}" class="w-full bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 rounded-2xl px-4 py-3 text-sm font-bold"></textarea>
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="file" name="file" class="flex-1 bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 rounded-xl p-2 text-xs font-bold">
                <button class="bg-orange-600 text-white px-7 py-3 rounded-xl text-xs font-black">{{ __('إرسال') }}</button>
            </div>
        </form>
        @else
            <div class="p-5 border-t border-emerald-100 bg-emerald-50 text-emerald-700 text-xs font-black">{{ __('تم إكمال الطلب وحذف الملفات المرفقة من التخزين.') }}</div>
        @endif
    </section>
</div>
@endsection
