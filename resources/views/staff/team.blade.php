@extends('layouts.staff')

@section('title', 'بيانات الفريق')
@section('breadcrumb', 'بيانات الفريق')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div>
        <h1 class="text-xl font-black text-slate-800">بيانات الفريق</h1>
        <p class="text-xs text-slate-400 font-bold mt-1">كل بيانات التواصل والملف الشخصي لأعضاء الفريق النشطين بمكان واحد</p>
    </div>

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
                            <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-navy-50 text-navy-700 border border-navy-100">🔗 مرتبط بحساب أدمن</span>
                        @endif
                    </div>
                    <p class="text-[11px] font-bold text-gold-600 mt-0.5">{{ $member->job_title ?: match($member->staff_role) { 'manager' => 'مدير المهام', 'monitor' => 'مراقب الأداء', default => 'موظف' } }}</p>
                    <p class="text-[10px] font-bold text-slate-400" dir="ltr">{{ $member->email }}</p>
                </div>
            </div>

            @if($member->team_bio)
                <p class="text-xs text-slate-500 font-medium mt-4 leading-relaxed">{{ $member->team_bio }}</p>
            @endif

            <div class="grid grid-cols-2 gap-3 mt-4 pt-4 border-t border-slate-50">
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">مكان السكن</p>
                    <p class="text-xs font-bold text-slate-700 mt-0.5">{{ $member->location ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">رقم الجوال</p>
                    <p class="text-xs font-bold text-slate-700 mt-0.5" dir="ltr">{{ $member->phone ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">رقم احتياطي</p>
                    <p class="text-xs font-bold text-slate-700 mt-0.5" dir="ltr">{{ $member->backup_phone ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">إيميل احتياطي</p>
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
            <p class="text-xs font-bold text-slate-400">لا يوجد أعضاء فريق نشطين حالياً.</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
