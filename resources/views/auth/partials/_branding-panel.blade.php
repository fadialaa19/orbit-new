{{-- لوحة العرض الجانبية المشتركة بين صفحتي تسجيل الدخول والتسجيل - مخفية على الجوال والتابلت (lg وما فوق فقط) --}}
<div class="hidden lg:flex lg:order-2 flex-col justify-center px-4 h-full overflow-y-auto py-2">
    <div class="flex items-center gap-3 mb-10">
        <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" class="w-11 h-11 rounded-2xl object-cover" alt="Orbit">
        <span class="text-2xl font-black text-slate-800 dark:text-white">Orbit</span>
    </div>

    <h1 class="text-3xl xl:text-4xl font-black text-slate-800 dark:text-white leading-tight mb-4">
        {{ __('فرصتك القادمة قد تكون') }}
        <span class="grad-text">{{ __('أبعد') }}</span>
        {{ __('مما تتخيل.') }}
    </h1>
    <p class="text-slate-500 dark:text-navy-200 font-bold text-lg mb-10">
        {{ __('اكتشف المنح والفرص الدراسية حول العالم مع Orbit') }}
    </p>

    <div class="relative max-w-md">
        <div class="rounded-[2rem] overflow-hidden shadow-2xl shadow-gold-100/40 dark:shadow-none border border-white/60 dark:border-navy-700">
            <img src="{{ asset('assets/images/auth-illustration.jpg') }}" alt="Orbit" class="w-full h-auto object-cover">
        </div>

        {{-- شرائح عائمة موضوعة بمنطق (start/end) عشان تنعكس صح بالاتجاهين --}}
        <div class="absolute top-6 -start-6 xl:-start-10 bg-white dark:bg-navy-800 rounded-2xl shadow-lg px-4 py-3 flex items-center gap-2 border border-slate-50 dark:border-navy-700">
            <span class="w-8 h-8 rounded-xl bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-base shrink-0">🎓</span>
            <span class="text-xs font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('منح دراسية') }}</span>
        </div>

        <div class="absolute bottom-10 -start-6 xl:-start-10 bg-white dark:bg-navy-800 rounded-2xl shadow-lg px-4 py-3 flex items-center gap-2 border border-slate-50 dark:border-navy-700">
            <span class="w-8 h-8 rounded-xl bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-base shrink-0">🏛️</span>
            <span class="text-xs font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('جامعات') }}</span>
        </div>

        <div class="absolute top-16 -end-6 xl:-end-10 bg-white dark:bg-navy-800 rounded-2xl shadow-lg px-4 py-3 flex items-center gap-2 border border-slate-50 dark:border-navy-700">
            <span class="w-8 h-8 rounded-xl bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-base shrink-0">🌍</span>
            <span class="text-xs font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('فرص عالمية') }}</span>
        </div>

        <div class="absolute bottom-16 -end-6 xl:-end-10 bg-white dark:bg-navy-800 rounded-2xl shadow-lg px-4 py-3 flex items-center gap-2 border border-slate-50 dark:border-navy-700">
            <span class="w-8 h-8 rounded-xl bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-base shrink-0">🧑‍🎓</span>
            <span class="text-xs font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('مستقبلك') }}</span>
        </div>
    </div>
</div>
