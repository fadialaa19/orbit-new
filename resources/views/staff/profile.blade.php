@extends('layouts.staff')

@section('title', __('ملفي الشخصي'))
@section('breadcrumb', __('ملفي الشخصي'))

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm font-bold px-5 py-3 rounded-2xl">{{ __(session('success')) }}</div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-100 text-rose-700 text-sm font-bold px-5 py-3 rounded-2xl space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- بيانات الملف الشخصي --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-lg font-black text-slate-900">{{ __('ملفي الشخصي') }}</h1>
            <span class="text-[10px] font-black px-3 py-1.5 rounded-xl {{ $member->show_on_site ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">
                {{ $member->show_on_site ? '✓ ظاهر للعامة على الموقع' : 'غير ظاهر على الموقع (يتحكم به الأدمن)' }}
            </span>
        </div>

        <p class="text-[11px] text-slate-400 font-bold mb-6">{{ __('هذه البيانات خاصة بك وبالأدمن فقط، ولا يشوفها زملاؤك. الصورة والنبذة وروابط التواصل هي يلي ممكن تظهر للعامة على الموقع إذا فعّل الأدمن هذا الخيار لك.') }}</p>

        {{-- الرصيد الحالي: يتحكم بيه الأدمن مباشرة (يزيد تلقائياً عند اعتماد مهام مسعّرة) --}}
        <div class="bg-gradient-to-l from-gold-50 to-white border border-gold-100 rounded-2xl px-5 py-4 mb-6 flex items-center justify-between">
            <div>
                <p class="text-[11px] font-black text-gold-700 uppercase tracking-widest mb-1">{{ __('رصيدك الحالي') }}</p>
                <p class="text-[10px] text-slate-400 font-bold">{{ __('يزيد تلقائياً عند اعتماد المهام المسعّرة، ويديره الأدمن مباشرة') }}</p>
            </div>
            <span class="text-2xl font-black text-gold-700">{{ number_format((float) $member->balance, 2) }} ₪</span>
        </div>

        @if($member->hasLinkedProfile())
            <div class="bg-navy-50 border border-navy-100 text-navy-700 text-[11px] font-bold px-4 py-3 rounded-xl mb-6 flex items-start gap-2">
                <span>🔗</span>
                <span>{{ __('حسابك هذا مرتبط بحساب أدمن على نفس المنصة. الصورة والنبذة وروابط التواصل مشتركة بين الحسابين: أي تعديل تحفظه هون بينعكس مباشرة على حسابك كأدمن، والعكس صحيح.') }}</span>
            </div>
        @endif

        <form action="{{ route('staff.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gold-100 text-gold-700 flex items-center justify-center text-xl font-black overflow-hidden shrink-0">
                    @if($member->avatar)
                        <img src="{{ $member->avatar }}" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr($member->name, 0, 1) }}
                    @endif
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('صورتك الشخصية') }}</label>
                    <input type="file" name="avatar" accept="image/*" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-3 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black file:text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('مكان السكن') }}</label>
                    <input type="text" name="location" value="{{ old('location', $member->location) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                </div>
                <div>
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رقم جوال للتواصل') }}</label>
                    <input type="text" name="phone" dir="ltr" value="{{ old('phone', $member->phone) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                </div>
                <div>
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رقم جوال احتياطي') }}</label>
                    <input type="text" name="backup_phone" dir="ltr" value="{{ old('backup_phone', $member->backup_phone) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                </div>
                <div>
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('إيميل احتياطي') }}</label>
                    <input type="email" name="backup_email" dir="ltr" value="{{ old('backup_email', $member->backup_email) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('نبذة عنك') }}</label>
                <textarea name="team_bio" rows="3" placeholder="{{ __('عرّف زوار الموقع عنك بشكل مختصر...') }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">{{ old('team_bio', $member->team_bio) }}</textarea>
            </div>

            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-3">{{ __('روابط التواصل الاجتماعي') }}</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="url" name="instagram_url" dir="ltr" placeholder="{{ __('رابط انستقرام') }}" value="{{ old('instagram_url', $member->instagram_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="facebook_url" dir="ltr" placeholder="{{ __('رابط فيسبوك') }}" value="{{ old('facebook_url', $member->facebook_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="telegram_url" dir="ltr" placeholder="{{ __('رابط تيليجرام') }}" value="{{ old('telegram_url', $member->telegram_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="twitter_url" dir="ltr" placeholder="{{ __('رابط إكس (تويتر)') }}" value="{{ old('twitter_url', $member->twitter_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="linkedin_url" dir="ltr" placeholder="{{ __('رابط لينكدإن') }}" value="{{ old('linkedin_url', $member->linkedin_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <input type="url" name="whatsapp_url" dir="ltr" placeholder="{{ __('رابط واتساب (https://wa.me/9705xxxxxxx)') }}" value="{{ old('whatsapp_url', $member->whatsapp_url) }}" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold focus:border-gold-500 focus:bg-white outline-none transition sm:col-span-2">
                </div>
            </div>

            <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">{{ __('حفظ التعديلات') }}</button>
        </form>
    </div>

    {{-- تغيير كلمة المرور --}}
    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-6">
        <h2 class="text-lg font-black text-slate-900 mb-2">{{ $member->hasLinkedProfile() ? 'تعيين كلمة مرور لحسابك كموظف' : 'تغيير كلمة المرور' }}</h2>
        @if($member->hasLinkedProfile())
            <p class="text-[11px] text-slate-400 font-bold mb-6">{{ __('حسابك كموظف مرتبط تلقائياً بحسابك كأدمن وله كلمة مرور عشوائية ما حد يعرفها. عيّن هون كلمة مرور توصل فيها لحسابك كموظف بشكل مستقل (مثلاً من /staff/login) بدون المرور عبر لوحة الأدمن.') }}</p>
        @endif
        <form action="{{ route('staff.profile.password') }}" method="POST" class="space-y-4">
            @csrf
            @unless($member->hasLinkedProfile())
            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('كلمة المرور الحالية') }}</label>
                <div class="relative" x-data="{ pwShow: false }">
                    <input type="password" :type="pwShow ? 'text' : 'password'" name="current_password" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                        <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>
            @endunless
            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('كلمة المرور الجديدة') }}</label>
                <div class="relative" x-data="{ pwShow: false }">
                    <input type="password" :type="pwShow ? 'text' : 'password'" name="password" required minlength="8" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                        <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('تأكيد كلمة المرور الجديدة') }}</label>
                <div class="relative" x-data="{ pwShow: false }">
                    <input type="password" :type="pwShow ? 'text' : 'password'" name="password_confirmation" required dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 pr-11 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 right-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                        <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <button type="submit" class="w-full bg-navy-900 text-white py-3.5 rounded-xl font-black text-sm hover:bg-navy-800 shadow-lg transition-all">{{ $member->hasLinkedProfile() ? 'تعيين كلمة المرور' : 'تغيير كلمة المرور' }}</button>
        </form>
    </div>
</div>
@endsection
