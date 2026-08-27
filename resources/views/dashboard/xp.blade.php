@extends('layouts.dashboard')
@section('title', __('نقاطي'))

@section('content')
<div class="bg-slate-50 dark:bg-navy-900 min-h-screen py-10 px-4 md:px-10" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}"
     x-data="{
        copied: false,
        shareUrl: '{{ url('/register?ref=' . auth()->id()) }}',
        seconds: {{ (int) $user->total_time_spent_seconds }},
        tick: null,
        init() {
            this.tick = setInterval(() => { this.seconds++ }, 1000);
        },
        // عداد الساعة الحالية: بيعد من 00:00 لـ 59:59 وبعدين يرجع للصفر من جديد،
        // يمثّل تقدمك الفعلي نحو الـ 25 XP يلي بتاخدهم كل ما تكمّل ساعة كاملة.
        formattedCycle() {
            const remainder = this.seconds % 3600;
            const m = Math.floor(remainder / 60);
            const s = remainder % 60;
            const pad = n => n.toString().padStart(2, '0');
            return pad(m) + ':' + pad(s);
        },
        hoursCompleted() {
            return Math.floor(this.seconds / 3600);
        }
     }">
    <div class="max-w-6xl mx-auto">

        <div class="mb-10">
            <h1 class="text-3xl font-black text-slate-800 dark:text-navy-100 flex items-center gap-3">⚡ {{ __('نقاط XP الخاصة فيك') }}</h1>
            <p class="text-slate-500 dark:text-navy-300 font-bold mt-2">{{ __('كل شي تحتاج تعرفه عن نظام النقاط بأوربيت، وكيف تستفيد منه') }}</p>
        </div>

        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="mb-6 p-4 bg-emerald-500 text-white rounded-2xl text-sm font-bold flex items-center gap-2">
            ✅ {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="mb-6 p-4 bg-rose-50 border border-rose-100 text-rose-600 rounded-2xl text-sm font-bold">
            ⚠️ {{ session('error') }}
        </div>
        @endif

        {{-- بطاقة المستوى والوقت --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 shadow-sm border border-slate-100 dark:border-navy-700">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-sm font-black text-slate-700 dark:text-navy-100">{{ __('المستوى :level', ['level' => $currentLevel]) }}</span>
                    <span class="text-xs font-bold text-slate-400 dark:text-navy-300">{{ $xpInCurrentLevel }}/1000 XP</span>
                </div>
                <div class="w-full h-3 bg-slate-100 dark:bg-navy-900 rounded-full overflow-hidden mb-3">
                    <div class="h-full bg-gradient-to-r from-gold-500 to-gold-600 rounded-full transition-all duration-1000" style="width: {{ $progressPercentage }}%"></div>
                </div>
                <p class="text-xs font-bold text-slate-400 dark:text-navy-300">{{ __('تبقى :xp XP للمستوى التالي', ['xp' => $xpRemaining]) }}</p>
                <div class="mt-6 pt-6 border-t border-slate-100 dark:border-navy-700 flex items-center justify-between">
                    <span class="text-sm font-black text-slate-700 dark:text-navy-100">{{ __('رصيدك الإجمالي') }}</span>
                    <span class="text-2xl font-black text-gold-600">{{ $user->xp }} XP</span>
                </div>
            </div>

            <div class="bg-gradient-to-br from-navy-900 to-navy-950 rounded-[2.5rem] p-8 shadow-sm text-white relative overflow-hidden">
                <div class="absolute -top-10 -left-10 w-40 h-40 bg-white/5 rounded-full"></div>
                <div class="relative flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-black text-gold-300 mb-2">⏱️ {{ __('تقدمك نحو الساعة القادمة') }}</p>
                        <p class="text-4xl md:text-5xl font-black tracking-wider" style="font-variant-numeric: tabular-nums;" x-text="formattedCycle()"></p>
                        <p class="text-xs font-bold text-slate-300 mt-3">{{ __('دقيقة : ثانية — كل ساعة كاملة بتضيفلك 25 XP تلقائياً') }}</p>
                    </div>
                    <div class="shrink-0 bg-white/10 backdrop-blur rounded-2xl px-4 py-3 text-center border border-white/10">
                        <p class="text-2xl font-black text-gold-300" x-text="hoursCompleted()"></p>
                        <p class="text-[9px] font-black text-slate-300 uppercase tracking-wider mt-1 leading-tight">{{ __('ساعة') }}<br>{{ __('مكتملة') }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- شرح آلية النقاط --}}
        <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 shadow-sm border border-slate-100 dark:border-navy-700 mb-8">
            <h3 class="font-black text-slate-800 dark:text-navy-100 text-lg mb-6">{{ __('كيف تجمع نقاط XP؟') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="bg-slate-50 dark:bg-navy-900 rounded-3xl p-6 border border-slate-100 dark:border-navy-700">
                    <span class="w-12 h-12 rounded-2xl bg-gold-100 text-gold-600 flex items-center justify-center text-xl mb-4">🤝</span>
                    <p class="font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('+25 XP لكل دعوة ناجحة') }}</p>
                    <p class="text-xs font-bold text-slate-500 dark:text-navy-300 leading-relaxed">{{ __('لما تدعو صديق ويسجل من رابطك، بتاخد 25 نقطة - بس بعد ما يكمّل صديقك 50% من ملفه الشخصي (اسمه، بياناته، مستنداته)، مش لمجرد إنه سجّل. هيك منضمن إنه الدعوة حقيقية ومش حساب فاضي.') }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-navy-900 rounded-3xl p-6 border border-slate-100 dark:border-navy-700">
                    <span class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl mb-4">⏱️</span>
                    <p class="font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('+25 XP لكل ساعة تصفح') }}</p>
                    <p class="text-xs font-bold text-slate-500 dark:text-navy-300 leading-relaxed">{{ __('كل ساعة فعلية تقضيها متصفح الموقع (مش مجرد فاتح تاب وغير موجود) بتضيفلك 25 نقطة تلقائياً بدون أي إجراء منك.') }}</p>
                </div>
                <div class="bg-slate-50 dark:bg-navy-900 rounded-3xl p-6 border border-slate-100 dark:border-navy-700">
                    <span class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl mb-4">🛍️</span>
                    <p class="font-black text-slate-800 dark:text-navy-100 mb-2">{{ __('استبدل نقاطك بخدمات حقيقية') }}</p>
                    <p class="text-xs font-bold text-slate-500 dark:text-navy-300 leading-relaxed">{{ __('من تقديم مجاني على منحة لحد كتابة سيرة ذاتية وخطابات - شوف متجر الخدمات تحت واختر يلي يناسبك.') }}</p>
                </div>
            </div>
        </div>

        {{-- متجر استبدال النقاط --}}
        <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 shadow-sm border border-slate-100 dark:border-navy-700 mb-8"
             x-data="{
                confirmOpen: false,
                selected: { id: null, name: '', cost: 0, icon: '' },
                notes: '',
                chatOpenId: null,
                openConfirm(service) {
                    this.selected = service;
                    this.notes = '';
                    this.confirmOpen = true;
                }
             }">
            <div class="flex items-center justify-between mb-2">
                <h3 class="font-black text-slate-800 dark:text-navy-100 text-lg">🛍️ {{ __('متجر استبدال النقاط') }}</h3>
                <span class="text-xs font-black text-gold-600 bg-gold-50 dark:bg-navy-900 px-3 py-1.5 rounded-xl">⚡ {{ $user->xp }} XP</span>
            </div>
            <p class="text-xs font-bold text-slate-400 dark:text-navy-300 mb-6">{{ __('اختر خدمة وادفع تكلفتها من رصيد نقاطك - فريقنا بيتواصل معك بعد إرسال الطلب مباشرة') }}</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse($redemptionServices as $service)
                    @php $unlocked = $user->xp >= $service->xp_cost; @endphp
                    <div class="rounded-3xl p-5 border-2 transition-all {{ $unlocked ? 'border-gold-200 dark:border-gold-700 bg-gold-50/40 dark:bg-navy-900' : 'border-slate-100 dark:border-navy-700 bg-slate-50 dark:bg-navy-900 opacity-70' }}">
                        @if($service->icon_image)
                            <img src="{{ $service->icon_image }}" alt="" class="w-12 h-12 rounded-2xl object-cover border border-slate-100 dark:border-navy-700">
                        @else
                            <span class="text-3xl">{{ $service->icon }}</span>
                        @endif
                        <p class="font-black text-slate-800 dark:text-navy-100 text-sm mt-3 mb-1">{{ $service->name }}</p>
                        <p class="text-[11px] font-bold text-slate-500 dark:text-navy-300 leading-relaxed mb-4 min-h-[2.5rem]">{{ $service->description }}</p>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-black {{ $unlocked ? 'text-gold-600' : 'text-slate-400' }}">⚡ {{ $service->xp_cost }} XP</span>
                        </div>
                        @if($unlocked)
                            <button type="button" @click="openConfirm({ id: {{ $service->id }}, name: @js($service->name), cost: {{ $service->xp_cost }}, icon: @js($service->icon) })"
                                    class="w-full bg-gold-600 text-white py-2.5 rounded-xl font-black text-xs hover:bg-gold-700 transition-all">
                                {{ __('استبدال الآن') }}
                            </button>
                        @else
                            <div class="w-full bg-slate-100 dark:bg-navy-800 text-slate-400 dark:text-navy-400 py-2.5 rounded-xl font-black text-xs text-center">
                                {{ __('ناقصك :xp XP', ['xp' => $service->xp_cost - $user->xp]) }}
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="col-span-full text-center text-slate-400 font-bold text-sm py-6">{{ __('لا توجد خدمات متاحة حالياً') }}</p>
                @endforelse
            </div>

            @if($redemptionRequests->isNotEmpty())
            <div class="mt-8 pt-6 border-t border-slate-100 dark:border-navy-700">
                <h4 class="font-black text-slate-700 dark:text-navy-100 text-sm mb-4">{{ __('طلباتك السابقة') }}</h4>
                <div class="space-y-2">
                    @php
                        $reqStatusMap = [
                            'pending' => [__('قيد الانتظار'), 'amber'],
                            'in_progress' => [__('جاري العمل'), 'sky'],
                            'completed' => [__('مكتملة'), 'emerald'],
                            'rejected' => [__('مرفوضة - استرجعت نقاطك'), 'rose'],
                        ];
                    @endphp
                    @foreach($redemptionRequests as $req)
                        @php [$rLabel, $rColor] = $reqStatusMap[$req->status] ?? [$req->status, 'slate']; @endphp
                        <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-navy-900 border border-slate-100 dark:border-navy-700">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="text-lg shrink-0">{{ $req->service?->icon ?? '🎁' }}</span>
                                <div class="min-w-0">
                                    <p class="text-[9px] font-black text-slate-400 dark:text-navy-400">{{ $req->reference }}</p>
                                    <p class="text-xs font-black text-slate-700 dark:text-navy-100 truncate">{{ $req->title ?: $req->service_name_snapshot }}</p>
                                    <p class="text-[10px] text-slate-400 dark:text-navy-300 font-bold">{{ $req->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="chatOpenId = {{ $req->id }}"
                                        class="px-2.5 py-1 rounded-lg text-[10px] font-black bg-white dark:bg-navy-800 border border-slate-200 dark:border-navy-700 text-slate-500 dark:text-navy-300 hover:text-gold-600 transition flex items-center gap-1">
                                    💬
                                    @if($req->messages->count())
                                        <span class="bg-gold-500 text-white rounded-full w-3.5 h-3.5 flex items-center justify-center text-[9px]">{{ $req->messages->count() }}</span>
                                    @endif
                                </button>
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-black bg-{{ $rColor }}-100 text-{{ $rColor }}-600">{{ $rLabel }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- مودال تأكيد الاستبدال --}}
            <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[100]">
                <div @click="confirmOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
                <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none">
                    <div x-show="confirmOpen" class="bg-white dark:bg-navy-800 rounded-[2rem] shadow-2xl w-full max-w-md pointer-events-auto">
                        <div class="p-6 border-b border-slate-100 dark:border-navy-700 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="text-2xl" x-text="selected.icon"></span>
                                <div>
                                    <h3 class="font-black text-slate-900 dark:text-navy-100" x-text="selected.name"></h3>
                                    <p class="text-xs font-bold text-gold-600" x-text="'⚡ ' + selected.cost + ' XP'"></p>
                                </div>
                            </div>
                            <button @click="confirmOpen = false" class="p-2 hover:bg-slate-50 dark:hover:bg-navy-700 rounded-xl transition">
                                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                        <form action="{{ route('dashboard.xp.redeem') }}" method="POST" class="p-6 space-y-4">
                            @csrf
                            <input type="hidden" name="service_id" :value="selected.id">
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 dark:text-navy-300 uppercase tracking-widest mb-2">{{ __('تفاصيل إضافية (اختياري)') }}</label>
                                <textarea name="notes" x-model="notes" rows="3" placeholder="{{ __('مثلاً: اسم المنحة اللي بدك تقدم عليها...') }}"
                                          class="w-full bg-slate-50 dark:bg-navy-900 border-2 border-slate-100 dark:border-navy-700 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 dark:text-navy-100 focus:border-gold-500 outline-none transition"></textarea>
                            </div>
                            <p class="text-[11px] font-bold text-slate-400 dark:text-navy-300">{{ __('بمجرد الإرسال بينخصم الرصيد فوراً وبيتواصل معك فريقنا قريباً.') }}</p>
                            <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">
                                {{ __('تأكيد الطلب') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- مودالات محادثة كل طلب استبدال --}}
            @foreach($redemptionRequests as $req)
            <div x-show="chatOpenId === {{ $req->id }}" x-cloak class="fixed inset-0 z-[100]">
                <div @click="chatOpenId = null" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-0"></div>
                <div class="fixed inset-0 flex items-center justify-center p-4 z-10 pointer-events-none overflow-y-auto">
                    <div x-show="chatOpenId === {{ $req->id }}" class="bg-white dark:bg-navy-800 rounded-[2rem] shadow-2xl w-full max-w-lg pointer-events-auto my-8 flex flex-col max-h-[85vh]">
                        <div class="p-6 border-b border-slate-100 dark:border-navy-700 flex items-center justify-between shrink-0">
                            <div>
                                <h3 class="font-black text-lg text-slate-900 dark:text-navy-100">{{ $req->title ?: $req->service_name_snapshot }}</h3>
                                <p class="text-xs font-bold text-slate-400 mt-1">{{ $req->reference }}</p>
                            </div>
                            <button @click="chatOpenId = null" class="p-2 hover:bg-slate-50 dark:hover:bg-navy-700 rounded-xl transition">
                                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>

                        <div class="flex-1 overflow-y-auto px-6 py-4 space-y-3">
                            @forelse($req->messages as $msg)
                                @php $fromMe = $msg->sender_type === 'user'; @endphp
                                <div class="flex flex-col {{ $fromMe ? 'items-end' : 'items-start' }}">
                                    <div class="max-w-[80%] rounded-2xl px-4 py-2.5 {{ $fromMe ? 'bg-gold-600 text-white rounded-br-sm' : 'bg-slate-100 dark:bg-navy-900 text-slate-800 dark:text-navy-100 rounded-bl-sm' }}">
                                        @if($msg->message_text)
                                            <p class="text-xs font-bold leading-relaxed">{{ $msg->message_text }}</p>
                                        @endif
                                        @if($msg->file_path)
                                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($msg->file_path) }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1.5 text-[11px] font-black {{ $fromMe ? 'text-white' : 'text-gold-600' }} mt-1 hover:underline">
                                                📎 {{ __('عرض الملف المرفق') }}
                                            </a>
                                        @endif
                                    </div>
                                    <span class="text-[10px] font-bold text-slate-400 mt-1 px-1">{{ $fromMe ? __('أنت') : __('فريق Orbit') }} · {{ $msg->created_at->diffForHumans() }}</span>
                                </div>
                            @empty
                                <p class="text-center text-xs font-bold text-slate-400 py-8">{{ __('لا توجد رسائل بعد - فريقنا رح يتواصل معك هون قريباً.') }}</p>
                            @endforelse
                        </div>

                        <form action="{{ route('dashboard.xp-redemptions.messages.store', $req) }}" method="POST" enctype="multipart/form-data" class="p-6 border-t border-slate-100 dark:border-navy-700 shrink-0 space-y-2">
                            @csrf
                            <textarea name="message_text" rows="2" placeholder="{{ __('اكتب رسالتك...') }}"
                                      class="w-full bg-slate-50 dark:bg-navy-900 border-2 border-slate-100 dark:border-navy-700 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 dark:text-navy-100 focus:border-gold-500 outline-none transition"></textarea>
                            <div class="flex items-center gap-2">
                                <input type="file" name="file" class="flex-1 text-[11px] font-bold dark:text-navy-300">
                                <button type="submit" class="px-5 py-2.5 bg-gold-600 text-white rounded-xl text-xs font-black hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all shrink-0">{{ __('إرسال') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- رابط الدعوة --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-gold-500 via-gold-600 to-amber-600 p-8 rounded-[2.5rem] shadow-xl shadow-gold-200/50 mb-8">
            <div class="absolute -top-8 -left-8 w-32 h-32 bg-white/10 rounded-full"></div>
            <div class="absolute -bottom-10 -right-6 w-28 h-28 bg-white/10 rounded-full"></div>

            <div class="relative flex items-center gap-3 mb-5">
                <div class="w-14 h-14 bg-white/20 backdrop-blur rounded-2xl flex items-center justify-center text-3xl">🎁</div>
                <div>
                    <h4 class="font-black text-white text-lg">{{ __('رابط دعوتك الخاص') }}</h4>
                    <p class="text-sm text-gold-50 font-bold mt-0.5">{{ __('شاركه مع أصدقائك واكسب 25 XP عن كل صديق يفعّل حسابه') }}</p>
                </div>
            </div>

            <div class="relative flex items-center gap-2 bg-white/15 backdrop-blur p-2 rounded-2xl border border-white/20 overflow-hidden">
                <input type="text" readonly :value="shareUrl" class="bg-transparent border-0 text-sm font-bold px-3 text-white focus:ring-0 flex-1 min-w-0 truncate select-all" dir="ltr">
                <button @click="
                        navigator.clipboard.writeText(shareUrl);
                        copied = true;
                        setTimeout(() => copied = false, 2000);
                        if (window.confetti) { window.confetti({ particleCount: 90, spread: 70, origin: { y: 0.7 }, colors: ['#f5c518','#ffffff','#1a2942'] }); }
                    "
                        :class="copied ? 'bg-emerald-500 text-white' : 'bg-white text-gold-700 hover:bg-gold-50'"
                        class="px-6 py-3 rounded-xl font-black text-sm transition duration-300 flex-shrink-0 shadow-sm">
                    <span x-text="copied ? {{ Js::from('✅ ' . __('تم النسخ!')) }} : {{ Js::from(__('نسخ الرابط')) }}"></span>
                </button>
            </div>
        </div>

        {{-- سجل النقاط --}}
        <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 shadow-sm border border-slate-100 dark:border-navy-700">
            <h3 class="font-black text-slate-800 dark:text-navy-100 text-lg mb-6">{{ __('سجل نقاطك') }}</h3>
            <div class="space-y-3">
                @forelse($transactions as $tx)
                <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-navy-900 border border-slate-100 dark:border-navy-700">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-black shrink-0 {{ $tx->amount > 0 ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                            {{ $tx->amount > 0 ? '+' : '' }}{{ $tx->amount }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-black text-slate-700 dark:text-navy-100 truncate">{{ $tx->reason }}</p>
                            <p class="text-[11px] text-slate-400 dark:text-navy-300 font-bold">{{ $tx->created_by ? __('بواسطة الإدارة') : __('تلقائي') }} · {{ $tx->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                </div>
                @empty
                <p class="text-center text-slate-400 dark:text-navy-300 font-bold text-sm py-8">{{ __('لسه ما في أي نقاط مسجلة - ابدأ بدعوة أصدقائك أو تصفح الموقع لتكسب أول نقاطك!') }}</p>
                @endforelse
            </div>
            @if($transactions->hasPages())
                <div class="mt-6">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
