@extends('layouts.staff')

@section('title', __('بيانات الفريق'))
@section('breadcrumb', __('بيانات الفريق'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ editModal: false, editMember: {} }">
    <style>[x-cloak] { display: none !important; }</style>
    <div>
        <h1 class="text-xl font-black text-slate-800">{{ __('بيانات الفريق') }}</h1>
        <p class="text-xs text-slate-400 font-bold mt-1">{{ __('كل بيانات التواصل والملف الشخصي لأعضاء الفريق النشطين بمكان واحد') }}</p>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl p-4 text-sm font-bold">{{ __(session('success')) }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($members as $member)
        <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 p-6">
            <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gold-100 text-gold-700 flex items-center justify-center text-lg font-black overflow-hidden shrink-0">
                    @if($member->avatar)
                        <img src="{{ $member->avatar }}" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr($member->name, 0, 1) }}
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="text-sm font-black text-slate-800">{{ $member->name }}</p>
                        @if($member->hasLinkedProfile())
                            <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-navy-50 text-navy-700 border border-navy-100">{{ __('🔗 مرتبط بحساب أدمن') }}</span>
                        @endif
                    </div>
                    <p class="text-[11px] font-bold text-gold-600 mt-0.5">{{ $member->job_title ?: match($member->staff_role) { 'manager' => 'مدير المهام', 'monitor' => 'مراقب الأداء', default => 'موظف' } }}</p>
                    <p class="text-[10px] font-bold text-slate-400" dir="ltr">{{ $member->email }}</p>
                </div>
                @if($viewer->isManager())
                    <button @click="editMember = @js([
                        'id' => $member->id, 'name' => $member->name, 'job_title' => $member->job_title,
                        'location' => $member->location, 'phone' => $member->phone, 'backup_phone' => $member->backup_phone,
                        'backup_email' => $member->backup_email, 'team_bio' => $member->team_bio,
                        'whatsapp_url' => $member->whatsapp_url, 'instagram_url' => $member->instagram_url,
                        'facebook_url' => $member->facebook_url, 'telegram_url' => $member->telegram_url,
                        'twitter_url' => $member->twitter_url, 'linkedin_url' => $member->linkedin_url,
                    ]); editModal = true" class="shrink-0 p-2 bg-slate-50 hover:bg-gold-100 hover:text-gold-600 text-slate-400 rounded-xl border transition-all" title="{{ __('تعديل بياناته') }}">✏️</button>
                @endif
            </div>

            @if($member->team_bio)
                <p class="text-xs text-slate-500 font-medium mt-4 leading-relaxed">{{ $member->team_bio }}</p>
            @endif

            <div class="grid grid-cols-2 gap-3 mt-4 pt-4 border-t border-slate-50">
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ __('مكان السكن') }}</p>
                    <p class="text-xs font-bold text-slate-700 mt-0.5">{{ $member->location ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ __('رقم الجوال') }}</p>
                    <p class="text-xs font-bold text-slate-700 mt-0.5" dir="ltr">{{ $member->phone ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ __('رقم احتياطي') }}</p>
                    <p class="text-xs font-bold text-slate-700 mt-0.5" dir="ltr">{{ $member->backup_phone ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ __('إيميل احتياطي') }}</p>
                    <p class="text-xs font-bold text-slate-700 mt-0.5" dir="ltr">{{ $member->backup_email ?: '—' }}</p>
                </div>
            </div>

            @php
                $socials = [
                    'whatsapp_url' => 'واتساب', 'instagram_url' => 'انستقرام', 'facebook_url' => 'فيسبوك',
                    'telegram_url' => 'تيليجرام', 'twitter_url' => 'إكس', 'linkedin_url' => 'لينكدإن',
                ];
                $activeSocials = collect($socials)->filter(fn ($label, $key) => !empty($member->$key));
            @endphp
            @if($activeSocials->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 mt-4 pt-4 border-t border-slate-50">
                    @foreach($activeSocials as $key => $label)
                        <a href="{{ $member->$key }}" target="_blank" rel="noopener" class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-slate-50 text-slate-600 hover:bg-gold-50 hover:text-gold-600 transition-all">{{ $label }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        @empty
        <div class="md:col-span-2 bg-white rounded-[2rem] shadow-sm border border-slate-100 p-10 text-center">
            <p class="text-xs font-bold text-slate-400">{{ __('لا يوجد أعضاء فريق نشطين حالياً.') }}</p>
        </div>
        @endforelse
    </div>

    @if($viewer->isManager())
    {{-- مودال تعديل بيانات عضو الفريق --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-[100]">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div x-show="editModal" x-transition class="bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto pointer-events-auto">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-black text-lg text-slate-900">{{ __('تعديل بيانات') }} <span x-text="editMember.name"></span></h3>
                    <button @click="editModal = false" class="p-2 hover:bg-slate-50 rounded-xl">✕</button>
                </div>
                <form :action="'/staff/team/' + editMember.id" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('المسمى الوظيفي') }}</label>
                        <input type="text" name="job_title" x-model="editMember.job_title" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('مكان السكن') }}</label>
                            <input type="text" name="location" x-model="editMember.location" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رقم الجوال') }}</label>
                            <input type="text" name="phone" x-model="editMember.phone" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-left focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('رقم احتياطي') }}</label>
                            <input type="text" name="backup_phone" x-model="editMember.backup_phone" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-left focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('إيميل احتياطي') }}</label>
                            <input type="email" name="backup_email" x-model="editMember.backup_email" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold text-left focus:border-gold-500 focus:bg-white outline-none transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ __('نبذة تعريفية') }}</label>
                        <textarea name="team_bio" x-model="editMember.team_bio" rows="2" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-3 text-sm font-bold focus:border-gold-500 focus:bg-white outline-none transition"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="url" name="whatsapp_url" x-model="editMember.whatsapp_url" placeholder="{{ __('📱 واتساب') }}" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-left outline-none focus:border-gold-300">
                        <input type="url" name="instagram_url" x-model="editMember.instagram_url" placeholder="{{ __('📸 انستقرام') }}" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-left outline-none focus:border-gold-300">
                        <input type="url" name="facebook_url" x-model="editMember.facebook_url" placeholder="{{ __('📘 فيسبوك') }}" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-left outline-none focus:border-gold-300">
                        <input type="url" name="telegram_url" x-model="editMember.telegram_url" placeholder="{{ __('✈️ تيليجرام') }}" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-left outline-none focus:border-gold-300">
                        <input type="url" name="twitter_url" x-model="editMember.twitter_url" placeholder="{{ __('✖️ إكس') }}" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-left outline-none focus:border-gold-300">
                        <input type="url" name="linkedin_url" x-model="editMember.linkedin_url" placeholder="{{ __('💼 لينكدإن') }}" dir="ltr" class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold text-left outline-none focus:border-gold-300">
                    </div>
                    <button type="submit" class="w-full bg-gold-600 text-white py-3.5 rounded-xl font-black text-sm hover:bg-gold-700 transition-all">{{ __('حفظ التعديلات') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
