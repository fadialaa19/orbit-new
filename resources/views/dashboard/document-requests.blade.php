@extends('layouts.dashboard')
@section('title', __('طلب الأوراق الرسمية'))

@section('content')
<div class="bg-slate-50 dark:bg-navy-900 min-h-screen py-10 px-4 md:px-10" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" x-data="{ selected: '' }">
    <div class="max-w-4xl mx-auto">

        <div class="mb-10">
            <h1 class="text-3xl font-black text-slate-800 dark:text-navy-100">{{ __('طلب استخراج الأوراق الرسمية') }}</h1>
            <p class="text-slate-500 dark:text-navy-300 font-bold mt-2">{{ __('فريقنا بيتابع استخراج أوراقك الرسمية من الوزارات الفلسطينية نيابة عنك') }}</p>
        </div>

        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="mb-6 p-4 bg-emerald-500 text-white rounded-2xl text-sm font-bold flex items-center gap-2">
            ✅ {{ __(session('success')) }}
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 p-4 bg-rose-50 border border-rose-100 text-rose-600 rounded-2xl text-sm font-bold">
            ⚠️ {{ __(session('error')) }}
        </div>
        @endif

        @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border border-rose-100 text-rose-600 rounded-2xl text-sm font-bold">
            {{ $errors->first() }}
        </div>
        @endif

        @if(!$serviceEnabled)
        {{-- الخدمة متوقفة مؤقتاً --}}
        <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-10 shadow-sm border border-slate-100 dark:border-navy-700 mb-10 text-center">
            <div class="text-5xl mb-4">🛠️</div>
            <h2 class="text-xl font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('خدمة استخراج الأوراق متوقفة مؤقتاً') }}</h2>
            <p class="text-slate-500 dark:text-navy-300 font-bold text-sm max-w-md mx-auto">{{ __('مندوب استخراج الأوراق مش متوفر حالياً، رح تنفتح الخدمة قريباً. تقدر تتابع حالة طلباتك السابقة تحت.') }}</p>
        </div>
        @else
        {{-- فورم طلب مستند جديد --}}
        <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 md:p-10 shadow-sm border border-slate-100 dark:border-navy-700 mb-10">
            <form action="{{ route('dashboard.document-requests.submit') }}" method="POST" class="space-y-8">
                @csrf

                <div>
                    <label class="block text-sm font-black text-slate-700 dark:text-navy-100 mb-4">{{ __('اختر المستند اللي بدك تستخرجه') }}</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($documents as $doc)
                        <label class="flex items-start gap-4 p-5 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="selected === @js($doc->title) ? 'border-gold-500 bg-gold-50' : 'border-slate-100 dark:border-navy-700 hover:border-slate-200 dark:hover:border-navy-600'">
                            <input type="radio" name="document_type" value="{{ $doc->title }}" x-model="selected" required class="mt-1 w-5 h-5 text-gold-600 focus:ring-gold-500">
                            <div class="text-2xl shrink-0">{{ $doc->icon }}</div>
                            <div class="flex-1">
                                <p class="font-black text-slate-800 dark:text-navy-100 text-sm leading-snug">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($doc->title) : $doc->title }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-navy-300 font-bold mt-1">{{ app()->getLocale() === 'en' ? app(\App\Services\TranslationService::class)->translate($doc->source) : $doc->source }}</p>
                                @if($doc->show_price && $doc->price !== null)
                                    <p class="text-[11px] font-black text-gold-600 mt-1">💰 {{ rtrim(rtrim(number_format($doc->price, 2), '0'), '.') }}₪</p>
                                @endif
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-black text-slate-700 dark:text-navy-100 mb-2">{{ __('ملاحظات إضافية (اختياري)') }}</label>
                    <textarea name="notes" rows="4" placeholder="{{ __('أي تفاصيل بتساعدنا نخدمك بشكل أسرع...') }}"
                              class="w-full bg-slate-50 dark:bg-navy-900 border-2 border-transparent dark:border-navy-700 focus:border-gold-500 focus:bg-white dark:focus:bg-navy-900 rounded-2xl py-4 px-5 outline-none transition-all font-medium resize-none text-slate-800 dark:text-navy-100">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" :disabled="!selected"
                        class="w-full bg-gradient-to-r from-gold-600 to-gold-700 text-white py-5 rounded-[2rem] font-black text-lg shadow-xl hover:shadow-2xl hover:scale-[1.01] transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:scale-100 flex items-center justify-center gap-3">
                    {{ __('إرسال الطلب') }}
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </button>
            </form>
        </div>
        @endif

        {{-- طلباتي السابقة --}}
        <div>
            <h2 class="text-xl font-black text-slate-800 dark:text-navy-100 mb-5">{{ __('طلباتي السابقة') }}</h2>

            @forelse($myRequests as $request)
                @php
                    $statusMap = [
                        'pending' => ['bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300', __('قيد المراجعة')],
                        'open' => ['bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-300', __('قيد المتابعة')],
                        'closed' => ['bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300', __('مكتمل')],
                    ];
                    $current = $statusMap[$request->status] ?? $statusMap['pending'];
                @endphp
                <a href="{{ route('dashboard.tickets.show', $request) }}" class="block bg-white dark:bg-navy-800 rounded-2xl p-5 shadow-sm border border-slate-100 dark:border-navy-700 hover:border-gold-100 transition mb-3 flex items-center justify-between gap-4">
                    <div>
                        <p class="font-black text-slate-800 dark:text-navy-100 text-sm">{{ str_replace('📄 طلب استخراج مستند: ', '', $request->subject) }}</p>
                        <p class="text-[11px] text-slate-400 dark:text-navy-300 font-bold mt-1">{{ $request->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="px-3 py-1.5 rounded-full text-[11px] font-black shrink-0 {{ $current[0] }}">{{ $current[1] }}</span>
                </a>
            @empty
                <div class="bg-white dark:bg-navy-800 rounded-2xl p-10 text-center border border-slate-100 dark:border-navy-700">
                    <p class="text-slate-400 dark:text-navy-300 font-bold text-sm">{{ __('ما في أي طلبات سابقة، اطلب أول مستند من الفورم فوق') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
