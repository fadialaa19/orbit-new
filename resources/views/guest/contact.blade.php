@extends('layouts.app')

@section('title', __('تواصل معنا - Orbit'))
@section('meta_description', __('تواصل مع فريق Orbit لأي استفسار أو مساعدة بخصوص المنح الدراسية - نرد عليك بأسرع وقت ممكن.'))

@section('content')
{{-- ========================= HERO ========================= --}}
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="relative isolate overflow-hidden bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-20 sm:py-24 px-6">
    <div class="absolute inset-0 hero-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-40 -left-40 h-[26rem] w-[26rem] rounded-full bg-orange-300/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-orange-200/20 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto text-center" data-aos="fade-up">
        <span class="inline-flex items-center gap-2 bg-white/90 dark:bg-navy-900/90 border border-orange-100 dark:border-navy-700 text-orange-600 px-5 py-2.5 rounded-full text-sm font-black shadow-sm mb-6">
            <span>✦</span>
            {{ __('نحن هون لمساعدتك') }}
        </span>

        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-[1.15] tracking-tight text-slate-900 dark:text-navy-100">
            {{ __('تواصل') }}
            <span class="grad-text">{{ __('معنا') }}</span>
        </h1>

        <p class="mt-6 text-base sm:text-lg leading-8 text-slate-500 dark:text-navy-300 max-w-2xl mx-auto">
            {{ __('عندك سؤال، اقتراح، أو محتاج مساعدة؟ اكتبلنا وفريقنا رح يرد عليك بأقرب وقت ممكن.') }}
        </p>
    </div>
</section>

<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="px-6 pb-24 -mt-6 sm:-mt-10 relative z-10">
    <div class="max-w-6xl mx-auto">
        @if(session('success'))
            <div data-aos="fade-up" class="max-w-3xl mx-auto mb-10 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-300 rounded-3xl p-5 text-center font-black flex items-center justify-center gap-3">
                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                {{ __(session('success')) }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
            {{-- معلومات التواصل --}}
            <div class="lg:col-span-2 space-y-6" data-aos="fade-left">
                <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-orange-950 rounded-3xl p-8 text-white relative overflow-hidden shadow-xl">
                    <div class="absolute -top-10 -left-10 w-40 h-40 bg-orange-500/20 rounded-full blur-3xl"></div>
                    <div class="absolute -bottom-16 -right-10 w-52 h-52 bg-white/5 rounded-full blur-3xl"></div>
                    <h3 class="font-black text-xl mb-8 relative">{{ __('معلومات التواصل') }}</h3>

                    <div class="space-y-6 relative">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-orange-500/20 rounded-2xl flex items-center justify-center text-xl shrink-0">✉️</div>
                            <div>
                                <p class="text-[11px] text-white/50 font-bold uppercase tracking-widest">{{ __('البريد الإلكتروني') }}</p>
                                <p class="font-black" dir="ltr">{{ \App\Models\Setting::get('contact_email', 'orbit.ships@gmail.com') }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-orange-500/20 rounded-2xl flex items-center justify-center text-xl shrink-0">📞</div>
                            <div>
                                <p class="text-[11px] text-white/50 font-bold uppercase tracking-widest">{{ __('الهاتف') }}</p>
                                <p class="font-black" dir="ltr">{{ \App\Models\Setting::get('contact_phone', '+970 59 270 4945') }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-orange-500/20 rounded-2xl flex items-center justify-center text-xl shrink-0">⚡</div>
                            <div>
                                <p class="text-[11px] text-white/50 font-bold uppercase tracking-widest">{{ __('وقت الرد المتوقع') }}</p>
                                <p class="font-black">{{ __('خلال 24 ساعة') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-8 shadow-sm">
                    <h4 class="font-black text-slate-800 dark:text-navy-100 mb-3">{{ __('تحتاج جواب أسرع؟') }}</h4>
                    <p class="text-sm text-slate-500 dark:text-navy-300 leading-7 mb-5">{{ __('مساعدنا الذكي متاح على مدار الساعة أسفل الشاشة، بيقدر يجاوبك فوراً عن أي سؤال يخص المنح أو حسابك.') }}</p>
                    <a href="{{ route('guest.scholarships') }}" class="inline-flex items-center gap-2 text-orange-500 font-black hover:underline">
                        {{ __('استكشف المنح الدراسية') }}
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                </div>
            </div>

            {{-- الفورم --}}
            <div class="lg:col-span-3 bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-3xl p-8 md:p-10 shadow-xl" data-aos="fade-right">
                <form action="{{ route('guest.contact.submit') }}" method="POST" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('الاسم الكامل') }}</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="{{ __('أحمد محمد') }}"
                                   class="w-full bg-slate-50 dark:bg-navy-900 border-2 border-transparent focus:border-orange-400 focus:bg-white dark:focus:bg-navy-800 rounded-2xl py-4 px-5 outline-none transition-all font-medium text-slate-900 dark:text-navy-100">
                            @error('name') <p class="mt-1 text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('البريد الإلكتروني') }}</label>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="your.email@example.com" dir="ltr"
                                   class="w-full bg-slate-50 dark:bg-navy-900 border-2 border-transparent focus:border-orange-400 focus:bg-white dark:focus:bg-navy-800 rounded-2xl py-4 px-5 outline-none transition-all font-medium text-left text-slate-900 dark:text-navy-100">
                            @error('email') <p class="mt-1 text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('الموضوع') }}</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" required placeholder="{{ __('مثال: استفسار عن منحة') }}"
                               class="w-full bg-slate-50 dark:bg-navy-900 border-2 border-transparent focus:border-orange-400 focus:bg-white dark:focus:bg-navy-800 rounded-2xl py-4 px-5 outline-none transition-all font-medium text-slate-900 dark:text-navy-100">
                        @error('subject') <p class="mt-1 text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-navy-100 mb-2">{{ __('رسالتك') }}</label>
                        <textarea name="message" required rows="6" placeholder="{{ __('اكتب رسالتك هنا بالتفصيل...') }}"
                                  class="w-full bg-slate-50 dark:bg-navy-900 border-2 border-transparent focus:border-orange-400 focus:bg-white dark:focus:bg-navy-800 rounded-2xl py-4 px-5 outline-none transition-all font-medium resize-none text-slate-900 dark:text-navy-100">{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-pulse w-full bg-orange-500 hover:bg-orange-600 text-white py-4 rounded-2xl font-black text-lg shadow-xl transition-all duration-300 flex items-center justify-center gap-3">
                        {{ __('إرسال الرسالة') }}
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
