@extends('layouts.dashboard')

@section('title', __('خدماتنا'))

@section('header_search', '')

@section('content')
<div class="bg-slate-50 dark:bg-navy-950 min-h-screen py-12 px-4 md:px-10" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
    <div class="max-w-6xl mx-auto">

        <div class="text-center mb-16">
            <h1 class="text-4xl font-black text-gold-600 mb-4">{{ __('خدماتنا') }}</h1>
            <p class="text-slate-500 dark:text-navy-300 font-bold italic">{{ __('جميع الخدمات متاحة مجاناً بالكامل خلال الفترة الحالية') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-24">

            <div class="bg-white dark:bg-navy-800 rounded-[3rem] p-10 shadow-sm border border-slate-50 dark:border-navy-700 flex flex-col items-center hover:shadow-xl transition-shadow relative overflow-hidden group">
                <div class="w-16 h-16 bg-blue-50 rounded-3xl flex items-center justify-center text-3xl mb-6 group-hover:scale-110 transition-transform">⭐</div>
                <h3 class="text-2xl font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('أساسي') }}</h3>
                <p class="text-slate-400 dark:text-navy-300 text-xs font-bold mb-6">{{ __('للطلاب الذين يبدأون رحلتهم') }}</p>
                <div class="flex items-baseline gap-1 mb-8">
                    <span class="text-4xl font-black text-emerald-600">{{ __('مجاناً') }}</span>
                </div>
                <ul class="space-y-4 w-full mb-10">
                    @foreach([__('الوصول إلى 50 منحة'), __('تنبيهات أساسية'), __('محرك بحث متطور')] as $feature)
                    <li class="flex items-center justify-end gap-3 text-sm font-bold text-slate-600 dark:text-navy-300">
                        <span>{{ $feature }}</span>
                        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </li>
                    @endforeach
                </ul>
                <button class="w-full py-4 bg-slate-800 text-white rounded-2xl font-black hover:bg-slate-900 transition mt-auto">{{ __('ابدأ مجاناً') }}</button>
            </div>

            <div class="bg-white dark:bg-navy-800 rounded-[3rem] p-10 shadow-2xl shadow-gold-100 border-2 border-gold-500 flex flex-col items-center relative transform md:-translate-y-4">
                <div class="absolute top-6 left-1/2 -translate-x-1/2 bg-gold-600 text-white text-[10px] font-black px-4 py-1 rounded-full uppercase tracking-widest">{{ __('الأكثر طلباً') }}</div>
                <div class="w-16 h-16 bg-gold-100 rounded-3xl flex items-center justify-center text-3xl mb-6 mt-4">🚀</div>
                <h3 class="text-2xl font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('احترافي') }}</h3>
                <p class="text-slate-400 dark:text-navy-300 text-xs font-bold mb-6">{{ __('الأفضل للطلاب الجادين') }}</p>
                <div class="flex items-baseline gap-1 mb-8">
                    <span class="text-4xl font-black text-emerald-600">{{ __('مجاناً') }}</span>
                </div>
                <ul class="space-y-4 w-full mb-10">
                    @foreach([__('جميع مميزات الخطة الأساسية'), __('توصيات ذكاء اصطناعي'), __('مراجعة رسالة الدوافع'), __('استشارة فورية مع خبراء')] as $feature)
                    <li class="flex items-center justify-end gap-3 text-sm font-bold text-slate-600 dark:text-navy-300">
                        <span>{{ $feature }}</span>
                        <svg class="w-5 h-5 text-gold-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </li>
                    @endforeach
                </ul>
                <button class="w-full py-4 bg-gold-600 text-white rounded-2xl font-black hover:bg-gold-700 transition shadow-lg shadow-navy-100 mt-auto">{{ __('ابدأ الآن مجاناً') }}</button>

            </div>

            <div class="bg-white dark:bg-navy-800 rounded-[3rem] p-10 shadow-sm border border-slate-50 dark:border-navy-700 flex flex-col items-center hover:shadow-xl transition-shadow group">
                <div class="w-16 h-16 bg-gold-100 rounded-3xl flex items-center justify-center text-3xl mb-6 group-hover:scale-110 transition-transform">💎</div>
                <h3 class="text-2xl font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('بريميوم') }}</h3>
                <p class="text-slate-400 dark:text-navy-300 text-xs font-bold mb-6">{{ __('دعم كامل من البداية للنهاية') }}</p>
                <div class="flex items-baseline gap-1 mb-8">
                    <span class="text-4xl font-black text-emerald-600">{{ __('مجاناً') }}</span>
                </div>
                <ul class="space-y-4 w-full mb-10">
                    @foreach([__('مرافقة كاملة في عملية التقديم'), __('تجهيز ملف السيرة الذاتية'), __('تدريبات مقابلة شخصية'), __('دعم أولوية على مدار الساعة')] as $feature)
                    <li class="flex items-center justify-end gap-3 text-sm font-bold text-slate-600 dark:text-navy-300">
                        <span>{{ $feature }}</span>
                        <svg class="w-5 h-5 text-gold-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </li>
                    @endforeach
                </ul>
                <button class="w-full py-4 bg-slate-800 text-white rounded-2xl font-black hover:bg-slate-900 transition mt-auto">{{ __('تواصل معنا') }}</button>
            </div>
        </div>

        <h2 class="text-2xl font-black text-slate-800 dark:text-navy-100 text-center mb-10">{{ __('خدمات إضافية منفصلة') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-20">
            @foreach([
                [__('مراجعة رسالة التحفيز'), __('تحسين وتنسيق الخطاب الشخصي')],
                [__('تحسين السيرة الذاتية'), __('كتابة CV احترافي بنظام ATS')],
                [__('استشارة فردية'), __('جلسة 45 دقيقة مع خبير منح')],
                [__('تدريب على المقابلة'), __('تجهيزك لأهم أسئلة لجان القبول')]
            ] as $service)
            <div class="bg-white dark:bg-navy-800 p-6 rounded-3xl border border-slate-50 dark:border-navy-700 flex items-center justify-between hover:bg-gold-100/30 transition group">
                <button class="bg-white dark:bg-navy-900 border-2 border-slate-100 dark:border-navy-700 text-slate-500 dark:text-navy-300 px-6 py-2 rounded-xl text-xs font-black group-hover:border-gold-600 group-hover:text-gold-600 transition">{{ __('طلب الخدمة') }}</button>
                <div class="text-right">
                    <div class="flex items-center justify-end gap-2">
                        <span class="text-xl font-black text-emerald-600">{{ __('مجاناً') }}</span>
                        <h4 class="font-black text-slate-700 dark:text-navy-100">{{ $service[0] }}</h4>
                    </div>
                    <p class="text-slate-400 dark:text-navy-300 text-[10px] font-bold">{{ $service[1] }}</p>
                </div>
            </div>
            @endforeach
        </div>

        <div class="bg-gold-600 rounded-[3rem] p-10 text-center text-white relative overflow-hidden">
            <div class="relative z-10">
                <h3 class="text-2xl font-black mb-4">{{ __('لديك أسئلة؟') }}</h3>
                <p class="text-gold-100 font-bold mb-8">{{ __('نحن هنا لمساعدتك، جميع خدماتنا متاحة مجاناً حالياً') }}</p>
                <div class="flex flex-col md:flex-row justify-center gap-12">
                    <div class="flex flex-col items-center gap-2">
                        <span class="text-2xl">🎉</span>
                        <span class="font-black">{{ __('وصول مجاني كامل') }}</span>
                        <p class="text-[10px] text-navy-100">{{ __('لفترة محدودة') }}</p>
                    </div>
                    <div class="flex flex-col items-center gap-2">
                        <span class="text-2xl">🎧</span>
                        <span class="font-black">{{ __('دعم فني متميز') }}</span>
                        <p class="text-[10px] text-navy-100">{{ __('متاح على مدار الساعة') }}</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection