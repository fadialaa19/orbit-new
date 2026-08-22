{{-- لوحة العرض الجانبية المشتركة بين صفحتي تسجيل الدخول والتسجيل - مخفية على الجوال والتابلت (lg وما فوق فقط) --}}
{{-- self-start بدل الاعتماد على توسيط الأب عمودياً - المحتوى يلتصق بأعلى
     القسم حتى تضل مسافة فاضية تحت الصورة جوا الكارد، بدل ما تتوسط
     المسافة وتختفي أو تتقص من تحت. --}}
<div class="hidden lg:flex lg:order-2 flex-col items-center self-start px-4 w-full min-h-0">
    {{-- الشعار الأساسي يبقى أقصى اليسار دايماً (LTR) بغض النظر عن اتجاه الصفحة، والصورة والكتابة كل وحدة بمكانها --}}
    <div class="w-full flex items-center justify-start gap-2.5 mb-5 shrink-0" dir="ltr">
        <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" class="w-9 h-9 rounded-xl object-cover shrink-0" alt="Orbit">
        <span class="text-xl font-black text-slate-800 dark:text-white">Orbit</span>
    </div>

    {{-- باقي المحتوى (العنوان + الوصف + الصورة) في منتصف القسم --}}
    <h1 class="text-xl xl:text-2xl font-black text-slate-800 dark:text-white leading-snug mb-2 text-center shrink-0">
        <span class="block">{{ __('فرصتك القادمة قد تكون') }}</span>
        <span class="block"><span class="grad-text">{{ __('أبعد') }}</span> {{ __('مما تتخيل.') }}</span>
    </h1>
    <p class="text-slate-500 dark:text-navy-200 font-bold mb-4 text-center shrink-0">
        {{ __('اكتشف المنح والفرص الدراسية حول العالم مع Orbit') }}
    </p>

    <div class="relative w-full max-w-[260px] mx-auto min-h-0">
        <div class="rounded-[2rem] overflow-hidden shadow-2xl shadow-gold-100/40 dark:shadow-none border-2 border-white dark:border-navy-700 aspect-[1122/1402]">
            <img src="{{ asset('assets/images/auth-illustration.jpg') }}" alt="Orbit" class="w-full h-full object-cover">
        </div>

        {{-- شرائح عائمة موضوعة بمنطق (start/end) عشان تنعكس صح بالاتجاهين --}}
        <div class="absolute top-4 -start-4 xl:-start-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-sm shrink-0">🎓</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('منح دراسية') }}</span>
        </div>

        <div class="absolute bottom-16 -start-4 xl:-start-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-sm shrink-0">🏛️</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('جامعات') }}</span>
        </div>

        <div class="absolute top-1/3 -end-4 xl:-end-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-gold-100 dark:bg-navy-700 text-gold-600 flex items-center justify-center text-sm shrink-0">🌍</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('فرص عالمية') }}</span>
        </div>

        <div class="absolute bottom-10 -end-4 xl:-end-6 bg-white dark:bg-navy-800 rounded-xl shadow-lg px-3 py-2 flex items-center gap-1.5 border border-slate-50 dark:border-navy-700">
            <span class="w-6 h-6 rounded-lg bg-navy-100 dark:bg-navy-700 text-navy-700 dark:text-gold-400 flex items-center justify-center text-sm shrink-0">🧑‍🎓</span>
            <span class="text-[10px] font-black text-slate-700 dark:text-navy-100 whitespace-nowrap">{{ __('مستقبلك') }}</span>
        </div>
    </div>
</div>
