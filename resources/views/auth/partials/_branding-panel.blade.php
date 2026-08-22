{{-- لوحة العرض الجانبية المشتركة بين صفحتي تسجيل الدخول والتسجيل - مخفية على الجوال والتابلت (lg وما فوق فقط) --}}
{{-- self-start بدل الاعتماد على توسيط الأب عمودياً - المحتوى يلتصق بأعلى
     القسم حتى تضل مسافة فاضية تحت الصورة جوا الكارد، بدل ما تتوسط
     المسافة وتختفي أو تتقص من تحت. --}}
<div class="hidden lg:flex lg:order-2 flex-col items-center self-start px-4 w-full min-h-0">
    {{-- الشعار الأساسي: ثابت بأعلى القسم دايماً، بمعزل عن أي تعديل على
         حجم/مسافات الصورة تحته - أقصى اليسار دايماً (LTR) بغض النظر عن
         اتجاه الصفحة --}}
    <div class="w-full flex items-center justify-start gap-3 mb-5 shrink-0" dir="ltr">
        <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" class="w-12 h-12 rounded-xl object-cover shrink-0" alt="Orbit">
        <span class="text-2xl font-black uppercase tracking-wider text-slate-800 dark:text-white" style="font-family: 'Orbitron', sans-serif;">Orbit</span>
    </div>

    {{-- باقي المحتوى (العنوان + الوصف + الصورة) في منتصف القسم، بمسافات
         مضغوطة حتى تضل الصورة كاملة الظهور فوق أي ارتفاع شاشة معقول --}}
    <h1 class="text-lg xl:text-xl font-black text-slate-800 dark:text-white leading-snug mb-1 text-center shrink-0">
        <span class="block">{{ __('فرصتك القادمة قد تكون') }}</span>
        <span class="block"><span class="grad-text">{{ __('أبعد') }}</span> {{ __('مما تتخيل.') }}</span>
    </h1>
    <p class="text-slate-500 dark:text-navy-200 font-bold text-sm mb-3 text-center shrink-0">
        {{ __('اكتشف المنح والفرص الدراسية حول العالم مع Orbit') }}
    </p>

    <div class="relative w-full max-w-[255px] mx-auto min-h-0">
        <div class="rounded-[2rem] overflow-hidden shadow-2xl shadow-gold-100/40 dark:shadow-none border-2 border-slate-200 dark:border-navy-600 aspect-[1122/1402]">
            <img src="{{ asset('assets/images/auth-illustration.jpg') }}" alt="Orbit" class="w-full h-full object-cover">
        </div>

        {{-- شرائح عائمة برة الصورة تماماً، موصولة إلها بخط متقطع معطوف
             (مش خط مستقيم) عبر SVG، بمنطق (start/end) عشان تنعكس صح
             بالاتجاهين --}}

        {{-- منح دراسية: أعلى-يسار (الخط ينعطف لفوق) --}}
        <svg class="absolute top-[10%] -end-11 xl:-end-11 w-11 h-8 text-gold-500/70 overflow-visible" viewBox="0 0 44 32" fill="none">
            <path d="M44,20 Q22,20 4,4" stroke="currentColor" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round"/>
        </svg>
        <div class="absolute top-[6%] -end-32 xl:-end-36 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-100 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-sm shrink-0">🎓</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('منح دراسية') }}</span>
        </div>

        {{-- جامعات: أسفل-يسار (الخط ينعطف لتحت) --}}
        <svg class="absolute top-[56%] -end-11 xl:-end-11 w-11 h-8 text-gold-500/70 overflow-visible" viewBox="0 0 44 32" fill="none">
            <path d="M44,12 Q22,12 4,28" stroke="currentColor" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round"/>
        </svg>
        <div class="absolute top-[59%] -end-32 xl:-end-36 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-100 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-sm shrink-0">🏛️</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('جامعات') }}</span>
        </div>

        {{-- فرص عالمية: أعلى-يمين (الخط ينعطف لفوق) --}}
        <svg class="absolute top-[28%] -start-11 xl:-start-11 w-11 h-8 text-gold-500/70 overflow-visible" viewBox="0 0 44 32" fill="none">
            <path d="M0,20 Q22,20 40,4" stroke="currentColor" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round"/>
        </svg>
        <div class="absolute top-[24%] -start-32 xl:-start-36 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-100 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-sm shrink-0">🌍</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('فرص عالمية') }}</span>
        </div>

        {{-- مستقبلك: أسفل-يمين (الخط ينعطف لتحت) --}}
        <svg class="absolute top-[62%] -start-11 xl:-start-11 w-11 h-8 text-gold-500/70 overflow-visible" viewBox="0 0 44 32" fill="none">
            <path d="M0,12 Q22,12 40,28" stroke="currentColor" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round"/>
        </svg>
        <div class="absolute top-[65%] -start-32 xl:-start-36 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-100 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-sm shrink-0">🚀</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('مستقبلك') }}</span>
        </div>
    </div>
</div>
