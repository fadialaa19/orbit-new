{{-- لوحة العرض الجانبية المشتركة بين صفحتي تسجيل الدخول والتسجيل - مخفية على الجوال والتابلت (lg وما فوق فقط) --}}
<div class="hidden lg:flex lg:order-2 flex-col justify-center px-4 h-full min-h-0">
    <div class="flex items-center gap-2.5 mb-4 shrink-0">
        <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" class="w-9 h-9 rounded-xl object-cover" alt="Orbit">
        <span class="text-xl font-black text-slate-800 dark:text-white">Orbit</span>
    </div>

    <h1 class="text-xl xl:text-2xl font-black text-slate-800 dark:text-white leading-snug mb-2 shrink-0">
        {{ __('فرصتك القادمة قد تكون') }}
        <span class="grad-text">{{ __('أبعد') }}</span>
        {{ __('مما تتخيل.') }}
    </h1>
    <p class="text-slate-500 dark:text-navy-200 font-bold mb-4 shrink-0">
        {{ __('اكتشف المنح والفرص الدراسية حول العالم مع Orbit') }}
    </p>

    <div class="relative max-w-xs mx-auto lg:mx-0 min-h-0 flex-1">
        <div class="h-full rounded-[2rem] overflow-hidden shadow-2xl shadow-gold-100/40 dark:shadow-none border border-white/60 dark:border-navy-700">
            <img src="{{ asset('assets/images/auth-illustration.jpg') }}" alt="Orbit" class="w-full h-full object-cover">
        </div>

        {{-- شرائح عائمة موضوعة بمنطق (start/end) عشان تنعكس صح بالاتجاهين --}}
        <div class="absolute top-4 -start-4 xl:-start-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-sm shrink-0">🎓</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('منح دراسية') }}</span>
        </div>

        <div class="absolute bottom-8 -start-4 xl:-start-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-sm shrink-0">🏛️</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('جامعات') }}</span>
        </div>

        <div class="absolute top-12 -end-4 xl:-end-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-sm shrink-0">🌍</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('فرص عالمية') }}</span>
        </div>

        <div class="absolute bottom-12 -end-4 xl:-end-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-sm shrink-0">🧑‍🎓</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('مستقبلك') }}</span>
        </div>
    </div>
</div>
