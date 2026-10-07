<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" type="image/png">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('مهام الموظفين')) - Orbit</title>

    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('staffNotif', {
                unreadCount: 0,
                mentionCount: 0,
                dmCount: 0,
                notifications: [],
                async fetch() {
                    try {
                        const res = await fetch('{{ route('staff.notifications.latest') }}');
                        const data = await res.json();
                        this.notifications = data.notifications || [];
                        this.unreadCount = data.unread_count || 0;
                        this.mentionCount = data.mention_count || 0;
                        this.dmCount = data.dm_count || 0;
                    } catch (e) { console.error('Fetch staff notifications error', e); }
                },
                async markRead() {
                    if (this.unreadCount === 0) return;
                    this.unreadCount = 0;
                    this.mentionCount = 0;
                    try {
                        await fetch('{{ route('staff.notifications.mark-read') }}', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        });
                    } catch (e) { console.error('Mark read error', e); }
                },
                init() {
                    this.fetch();
                    setInterval(() => this.fetch(), 30000);
                },
            });
        });
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Cairo', sans-serif; letter-spacing: -0.01em; }
        [x-cloak] { display: none !important; }
    </style>
    @include('layouts.partials._localization')
</head>
<body class="bg-[#fbfcfe] min-h-screen text-slate-700" x-data="{ sidebarOpen: false }">

    @php $staff = auth()->guard('staff')->user(); @endphp

    <aside class="fixed inset-y-0 start-0 z-50 w-72 bg-white border-e border-slate-100 flex flex-col transition-transform duration-300 lg:translate-x-0 shadow-sm"
           :class="sidebarOpen ? 'translate-x-0' : '{{ app()->getLocale() === 'en' ? '-translate-x-full' : 'translate-x-full' }} lg:translate-x-0'">

        <div class="p-7 flex items-center gap-3">
            <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" class="w-11 h-11 rounded-2xl object-cover shadow-lg" alt="Orbit">
            <div>
                <h2 class="font-black text-xl text-slate-900 leading-tight">Orbit</h2>
                <p class="text-[11px] text-navy-700 font-bold uppercase tracking-wider">{{ __('نظام مهام الموظفين') }}</p>
            </div>
        </div>

        <nav class="flex-1 px-4 py-2 space-y-1.5 overflow-y-auto">
            <p class="text-xs font-black text-slate-400 mb-4 mt-2 px-4 uppercase tracking-widest">{{ __('القائمة') }}</p>
            <a href="{{ route('home') }}" class="block px-4 py-3 font-bold text-slate-600">{{ __('صفحة الطلاب') }}</a>

            <a href="{{ route('staff.tasks.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.tasks.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                <span>{{ __('مهامي') }}</span>
            </a>

            @if($staff && $staff->canViewTickets())
            <a href="{{ route('staff.tickets.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.tickets.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>{{ __('الطلبات المتوفرة حالياً') }}</span>
                @php $availableTicketsCount = \App\Models\ServiceTicket::where('status', 'pending')->count(); @endphp
                @if($availableTicketsCount > 0)
                    <span class="mr-auto min-w-[20px] h-5 px-1.5 bg-rose-500 text-white text-[10px] font-black rounded-full flex items-center justify-center">{{ $availableTicketsCount }}</span>
                @endif
            </a>
            @endif

            @if($staff && $staff->canViewPerformance())
            <a href="{{ route('staff.manage.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.manage.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>{{ __('إدارة المهام') }}</span>
            </a>
            @endif

            @if($staff && $staff->canViewPerformance())
            <a href="{{ route('staff.performance') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.performance') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>{{ __('لوحة الأداء') }}</span>
            </a>
            <a href="{{ route('staff.team.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.team.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M9 20H4v-2a3 3 0 015.356-1.857M9 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M13 7a4 4 0 11-8 0 4 4 0 018 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>{{ __('بيانات الفريق') }}</span>
            </a>
            @endif

            @if($staff && $staff->canAccessArchive())
            <a href="{{ route('staff.archive.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.archive.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0l-2.5 3H8.5L6 13"/></svg>
                <span>{{ __('الأرشيف') }}</span>
            </a>
            @endif

            <p class="text-xs font-black text-slate-400 mb-2 mt-6 px-4 uppercase tracking-widest">{{ __('التواصل') }}</p>

            <a href="{{ route('staff.meetings.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.meetings.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>{{ __('الاجتماعات') }}</span>
            </a>

            <a href="{{ route('staff.team-chat.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.team-chat.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span class="flex-1">{{ __('شات الفريق') }}</span>
                <span x-show="$store.staffNotif.mentionCount > 0" x-text="$store.staffNotif.mentionCount" class="min-w-[20px] h-5 px-1.5 bg-rose-500 text-white text-[10px] font-black rounded-full flex items-center justify-center"></span>
            </a>

            <a href="{{ route('staff.messages.index') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm transition-all {{ request()->routeIs('staff.messages.*') ? 'bg-gold-100 text-gold-600' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                <span class="flex-1">{{ __('الرسائل الخاصة') }}</span>
                <span x-show="$store.staffNotif.dmCount > 0" x-text="$store.staffNotif.dmCount" class="min-w-[20px] h-5 px-1.5 bg-rose-500 text-white text-[10px] font-black rounded-full flex items-center justify-center"></span>
            </a>

            <form method="POST" action="{{ route('staff.logout') }}" id="staff-logout-form" class="hidden">@csrf</form>
            <button onclick="document.getElementById('staff-logout-form').submit()" class="w-full group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm text-rose-500 hover:bg-rose-50 transition-all mt-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span>{{ __('تسجيل الخروج') }}</span>
            </button>
        </nav>

        @if($staff)
        <div class="p-6 border-t border-slate-50 bg-slate-50/30" x-data="{ statusOpen: false, status: @js($staff->custom_status) }">
            <div class="flex items-center gap-4 bg-white p-3 rounded-2xl shadow-sm border border-slate-100">
                <a href="{{ route('staff.profile.edit') }}" class="w-10 h-10 bg-navy-800 rounded-xl flex items-center justify-center text-white text-sm font-black uppercase shrink-0 overflow-hidden" title="{{ __('ملفي الشخصي') }}">
                    @if($staff->avatar)
                        <img src="{{ $staff->avatar }}" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr($staff->name, 0, 1) }}
                    @endif
                </a>
                <a href="{{ route('staff.profile.edit') }}" class="truncate flex-1">
                    <p class="text-xs font-black text-slate-900 leading-none">{{ $staff->name }}</p>
                    <p class="text-[10px] text-slate-400 font-bold mt-1">{{ $staff->job_title ?: match($staff->staff_role) { 'manager' => 'مدير المهام', 'monitor' => 'مراقب الأداء', default => 'موظف' } }}</p>
                </a>
                <button @click="statusOpen = !statusOpen" class="p-1.5 text-slate-300 hover:text-gold-600 transition shrink-0" title="{{ __('تغيير الحالة') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828a4 4 0 01-1.414.94l-3.114 1.212a.5.5 0 01-.65-.65l1.212-3.114a4 4 0 01.94-1.414z"/></svg>
                </button>
            </div>
            <p x-show="status" x-text="status" class="text-[10px] text-slate-400 font-bold mt-2 px-1"></p>
            <div x-show="statusOpen" x-cloak class="mt-2 grid grid-cols-2 gap-1.5">
                <template x-for="opt in ['🔴 في اجتماع', '💻 أبرمج الآن', '☕ استراحة', '🚀 مهمة عاجلة']" :key="opt">
                    <button type="button" @click="status = opt; statusOpen = false; $refs.statusForm.submit()" class="text-[10px] font-bold bg-slate-50 hover:bg-gold-100 text-slate-600 rounded-lg px-2 py-1.5 transition" x-text="opt"></button>
                </template>
                <button type="button" @click="status = null; statusOpen = false; $refs.statusForm.submit()" class="col-span-2 text-[10px] font-bold text-rose-400 hover:text-rose-600 transition py-1">{{ __('مسح الحالة') }}</button>
            </div>
            <form x-ref="statusForm" @submit.prevent="fetch('{{ route('staff.profile.status') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ custom_status: status }) })"></form>
        </div>
        @endif
    </aside>

    <div class="flex-1 flex flex-col min-h-screen lg:ms-72 transition-all">
        <header class="bg-white/80 backdrop-blur-xl border-b border-slate-100 px-8 py-4 sticky top-0 z-40 flex items-center justify-between" x-data="{ open: false }">
            <button @click="sidebarOpen = true" class="lg:hidden text-slate-600 p-2 hover:bg-slate-50 rounded-xl transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="text-xs font-black text-slate-800">@yield('breadcrumb')</span>

            <div class="relative">
                <button @click="open = !open; if (open) $store.staffNotif.markRead()" @click.away="open = false" class="relative p-2.5 bg-slate-50 text-slate-400 hover:text-gold-600 hover:bg-gold-100 rounded-2xl transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span x-show="$store.staffNotif.unreadCount > 0" x-text="$store.staffNotif.unreadCount" class="absolute top-1 left-1 min-w-[16px] h-4 px-1 bg-rose-500 text-white text-[9px] font-black rounded-full flex items-center justify-center"></span>
                </button>

                <div x-show="open" x-cloak x-transition class="absolute left-0 mt-3 w-80 bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden z-[60]">
                    <div class="p-4 border-b border-slate-50 bg-slate-50/50">
                        <span class="font-black text-xs text-slate-900 uppercase">{{ __('الإشعارات') }}</span>
                    </div>
                    <div class="max-h-96 overflow-y-auto">
                        <template x-if="$store.staffNotif.notifications.length === 0">
                            <p class="p-6 text-center text-[11px] text-slate-300 font-bold">{{ __('لا توجد إشعارات') }}</p>
                        </template>
                        <template x-for="n in $store.staffNotif.notifications" :key="n.id">
                            <a :href="n.link_url || '#'" class="block p-4 border-b border-slate-50 hover:bg-slate-50 transition" :class="n.link_url ? 'cursor-pointer' : 'cursor-default'">
                                <p class="text-[11px] font-black text-slate-900" x-text="n.title"></p>
                                <p x-show="n.body" class="text-[10px] font-bold text-slate-400 mt-1" x-text="n.body"></p>
                            </a>
                        </template>
                    </div>
                </div>
            </div>
            @include('layouts.partials._language-toggle')
        </header>

        <main class="flex-1 p-8">
            @if(session('success'))
                <div class="mb-6 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl p-4 text-sm font-bold">{{ __(session('success')) }}</div>
            @endif
            @if(session('error'))
                <div class="mb-6 bg-rose-50 border border-rose-100 text-rose-700 rounded-2xl p-4 text-sm font-bold">{{ __(session('error')) }}</div>
            @endif
            @yield('content')
        </main>
    </div>

    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 lg:hidden"></div>
@include('layouts.partials._deferred-translations')
</body>
</html>
