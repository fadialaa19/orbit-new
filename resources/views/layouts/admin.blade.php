<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}">
<head>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-H7HBHJX5PF"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());

      gtag('config', 'G-H7HBHJX5PF');
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" type="image/png">
<meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('لوحة الإدارة')) - Orbit</title>

    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Cairo', sans-serif; letter-spacing: -0.01em; }
        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #DB8A47; border-radius: 10px; }
    </style>
    @include('layouts.partials._localization')
</head>
<body class="bg-[#fbfcfe] min-h-screen text-slate-700" x-data="adminLayout()">

    <aside class="fixed inset-y-0 start-0 z-50 w-72 bg-white border-e border-slate-100 flex flex-col transition-transform duration-300 lg:translate-x-0 shadow-sm"
           :class="sidebarOpen ? 'translate-x-0' : '{{ app()->getLocale() === 'en' ? '-translate-x-full' : 'translate-x-full' }} lg:translate-x-0'">

        <div class="p-7 flex items-center gap-3">
            <img src="{{ asset('assets/images/logo-icon.png') . '?v=2' }}" class="w-11 h-11 rounded-2xl object-cover shadow-lg" alt="Orbit">
            <div>
                <h2 class="font-black text-xl text-slate-900 leading-tight">Orbit</h2>
                <p class="text-[11px] text-gold-500 font-bold uppercase tracking-wider">{{ __('لوحة الإدارة الذكية') }}</p>
            </div>
        </div>

        @php
            $canDashboard = auth()->user()->role === 'super_admin' || in_array('dashboard', auth()->user()->permissions ?? []);
            $canStudents = auth()->user()->role === 'super_admin' || in_array('students', auth()->user()->permissions ?? []);
            $canScholarships = auth()->user()->role === 'super_admin' || in_array('scholarships', auth()->user()->permissions ?? []) || in_array('scholarships-view', auth()->user()->permissions ?? []);
            $canSupport = auth()->user()->role === 'super_admin' || in_array('support', auth()->user()->permissions ?? []);
            $canOfficialDocs = auth()->user()->role === 'super_admin' || in_array('official-documents', auth()->user()->permissions ?? []);
            $canContacts = auth()->user()->role === 'super_admin' || in_array('contacts', auth()->user()->permissions ?? []);
            $canCommunities = auth()->user()->role === 'super_admin' || in_array('communities', auth()->user()->permissions ?? []) || $canSupport;
            $canAnnouncements = auth()->user()->role === 'super_admin' || in_array('announcements', auth()->user()->permissions ?? []) || $canSupport;
            $canMeets = auth()->user()->role === 'super_admin' || in_array('meets', auth()->user()->permissions ?? []) || $canSupport;
            $canXp = auth()->user()->role === 'super_admin' || in_array('xp', auth()->user()->permissions ?? []);
            $canXpRequests = auth()->user()->role === 'super_admin' || in_array('xp-requests', auth()->user()->permissions ?? []);
            $canServiceTickets = auth()->user()->role === 'super_admin' || in_array('service-tickets', auth()->user()->permissions ?? []);
            $canStaffAccounts = auth()->user()->role === 'super_admin' || in_array('staff-accounts', auth()->user()->permissions ?? []);
            $canFinance = auth()->user()->role === 'super_admin' || in_array('financial-reports', auth()->user()->permissions ?? []);
            $canAdmins = auth()->user()->role === 'super_admin' || in_array('admins', auth()->user()->permissions ?? []);
            $adminChatEnabled = \App\Models\Setting::get('admin_chat_enabled', true);

            $groupStudentsActive = request()->is('admin/students*', 'admin/scholarships*');
            $groupSupportActive = request()->is('admin/tickets*', 'admin/document-requests*', 'admin/contact-messages*', 'admin/communities*', 'admin/team-chat*');
            $groupContentActive = request()->is('admin/testimonials*', 'admin/announcements*', 'admin/meets*', 'admin/official-documents*');
            $groupSystemActive = request()->is('admin/xp*', 'admin/xp-redemptions*', 'admin/service-tickets*', 'admin/staff*', 'admin/finance*', 'admin/admins*', 'admin/settings*', 'admin/privacy-policy*');
        @endphp

        <nav class="flex-1 px-4 py-2 space-y-1.5 overflow-y-auto" x-data="{
            groupOpen: {
                students: {{ $groupStudentsActive ? 'true' : 'false' }} || JSON.parse(localStorage.getItem('admin_group_students') ?? 'false'),
                support: {{ $groupSupportActive ? 'true' : 'false' }} || JSON.parse(localStorage.getItem('admin_group_support') ?? 'false'),
                content: {{ $groupContentActive ? 'true' : 'false' }} || JSON.parse(localStorage.getItem('admin_group_content') ?? 'false'),
                system: {{ $groupSystemActive ? 'true' : 'false' }} || JSON.parse(localStorage.getItem('admin_group_system') ?? 'false'),
            },
            toggleGroup(key) {
                this.groupOpen[key] = !this.groupOpen[key];
                localStorage.setItem('admin_group_' + key, JSON.stringify(this.groupOpen[key]));
            }
        }">
            @if($canDashboard)
            <a href="{{ url('/admin/dashboard') }}"
               class="group flex items-center gap-4 px-4 py-3.5 rounded-xl font-black text-sm transition-all mb-1 {{ request()->is('admin/dashboard') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700' }}">
                <svg class="w-5 h-5 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>{{ __('نظرة عامة') }}</span>
            </a>
            @endif

            {{-- مجموعة: الطلاب والمنح --}}
            @if($canStudents || $canScholarships)
            <div>
                <button type="button" @click="toggleGroup('students')"
                        class="w-full flex items-center gap-4 px-4 py-3.5 rounded-xl font-black text-sm transition-all"
                        :class="groupOpen.students ? 'text-slate-900 bg-slate-50' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700'">
                    <svg class="w-5 h-5 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                    <span class="flex-1 text-right">{{ __('الطلاب والمنح') }}</span>
                    <svg class="w-4 h-4 opacity-50 transition-transform shrink-0" :class="groupOpen.students ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="groupOpen.students" class="relative mr-[1.65rem] pr-4 border-r-2 border-slate-100 space-y-1 mt-1 mb-1">
                    @if($canStudents)
                    <a href="{{ url('/admin/students') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/students*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('الطلاب') }}</span>
                        <span class="mr-auto px-2 py-0.5 bg-gold-100 text-gold-600 rounded-lg text-[10px] font-black">{{ \App\Models\User::where('role', 'student')->count() }}</span>
                    </a>
                    @endif
                    @if($canScholarships)
                    <a href="{{ url('/admin/scholarships') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/scholarships*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('المنح الدراسية') }}</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- مجموعة: الدعم والتواصل --}}
            @if($canSupport || $canOfficialDocs || $canContacts || $canCommunities || $adminChatEnabled)
            <div>
                <button type="button" @click="toggleGroup('support')"
                        class="w-full flex items-center gap-4 px-4 py-3.5 rounded-xl font-black text-sm transition-all"
                        :class="groupOpen.support ? 'text-slate-900 bg-slate-50' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700'">
                    <svg class="w-5 h-5 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    <span class="flex-1 text-right">{{ __('الدعم والتواصل') }}</span>
                    <svg class="w-4 h-4 opacity-50 transition-transform shrink-0" :class="groupOpen.support ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="groupOpen.support" class="relative mr-[1.65rem] pr-4 border-r-2 border-slate-100 space-y-1 mt-1 mb-1">
                    @if($canSupport)
                    <a href="{{ url('/admin/tickets') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/tickets*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('الدعم الفني') }}</span>
                        <span class="mr-auto px-2 py-0.5 bg-rose-100 text-rose-600 rounded-lg text-[10px] font-black">{{ \App\Models\SupportTicket::where('status', 'pending')->where(fn($q) => $q->where('subject', 'not like', '📄 طلب استخراج مستند:%')->orWhereNull('subject'))->count() }}</span>
                    </a>
                    @endif
                    @if($canOfficialDocs)
                    <a href="{{ route('admin.document-requests.index') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/document-requests*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('طلبات الأوراق الرسمية') }}</span>
                        <span class="mr-auto px-2 py-0.5 bg-rose-100 text-rose-600 rounded-lg text-[10px] font-black">{{ \App\Models\SupportTicket::where('subject', 'like', '📄 طلب استخراج مستند:%')->where('status', 'pending')->count() }}</span>
                    </a>
                    @endif
                    @if($canContacts)
                    <a href="{{ url('/admin/contact-messages') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/contact-messages*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('رسائل التواصل') }}</span>
                        @php $pendingContactCount = \App\Models\ContactMessage::pending()->count(); @endphp
                        @if($pendingContactCount > 0)
                            <span class="mr-auto px-2 py-0.5 bg-rose-100 text-rose-600 rounded-lg text-[10px] font-black">{{ $pendingContactCount }}</span>
                        @endif
                    </a>
                    @endif
                    @if($canCommunities)
                    <a href="{{ url('/admin/communities') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/communities*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('المجتمعات') }}</span>
                    </a>
                    @endif
                    @if($adminChatEnabled)
                    <a href="{{ route('admin.team-chat.index') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/team-chat*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('شات المدراء') }}</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- مجموعة: المحتوى والخدمات --}}
            @if($canContacts || $canAnnouncements || $canMeets || $canOfficialDocs)
            <div>
                <button type="button" @click="toggleGroup('content')"
                        class="w-full flex items-center gap-4 px-4 py-3.5 rounded-xl font-black text-sm transition-all"
                        :class="groupOpen.content ? 'text-slate-900 bg-slate-50' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700'">
                    <svg class="w-5 h-5 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span class="flex-1 text-right">{{ __('المحتوى والخدمات') }}</span>
                    <svg class="w-4 h-4 opacity-50 transition-transform shrink-0" :class="groupOpen.content ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="groupOpen.content" class="relative mr-[1.65rem] pr-4 border-r-2 border-slate-100 space-y-1 mt-1 mb-1">
                    @if($canContacts)
                    <a href="{{ url('/admin/testimonials') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/testimonials*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('تجارب الطلاب') }}</span>
                        <span class="mr-auto px-2 py-0.5 bg-amber-100 text-amber-600 rounded-lg text-[10px] font-black">{{ \App\Models\Testimonial::active()->count() }}</span>
                    </a>
                    @endif
                    @if($canAnnouncements)
                    <a href="{{ url('/admin/announcements') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/announcements*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('لوحة الإعلانات') }}</span>
                    </a>
                    @endif
                    @if($canMeets)
                    <a href="{{ route('admin.meets.index') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/meets*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('اللقاءات الإرشادية') }}</span>
                    </a>
                    @endif
                    @if($canOfficialDocs)
                    <a href="{{ url('/admin/official-documents') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/official-documents*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('الأوراق الرسمية') }}</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            {{-- مجموعة: الإدارة والنظام --}}
            @if($canXp || $canXpRequests || $canServiceTickets || $canStaffAccounts || $canFinance || $canAdmins)
            <div>
                <button type="button" @click="toggleGroup('system')"
                        class="w-full flex items-center gap-4 px-4 py-3.5 rounded-xl font-black text-sm transition-all"
                        :class="groupOpen.system ? 'text-slate-900 bg-slate-50' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-700'">
                    <svg class="w-5 h-5 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span class="flex-1 text-right">{{ __('الإدارة والنظام') }}</span>
                    <svg class="w-4 h-4 opacity-50 transition-transform shrink-0" :class="groupOpen.system ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="groupOpen.system" class="relative mr-[1.65rem] pr-4 border-r-2 border-slate-100 space-y-1 mt-1 mb-1">
                    @if($canXp)
                    <a href="{{ url('/admin/xp') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/xp*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('نقاط XP') }}</span>
                    </a>
                    @endif
                    @if($canXpRequests)
                    <a href="{{ route('admin.xp-redemptions.index') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/xp-redemptions*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('طلبات استبدال XP') }}</span>
                        @php $pendingRedemptionCount = \App\Models\XpRedemptionRequest::where('status', 'pending')->count(); @endphp
                        @if($pendingRedemptionCount > 0)
                            <span class="mr-auto px-2 py-0.5 bg-rose-100 text-rose-600 rounded-lg text-[10px] font-black">{{ $pendingRedemptionCount }}</span>
                        @endif
                    </a>
                    @endif
                    @if($canServiceTickets)
                    <a href="{{ route('admin.service-tickets.index') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/service-tickets*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('تذاكر خدمات الطلاب') }}</span>
                        @php $pendingTicketCount = \App\Models\ServiceTicket::where('status', 'pending')->count(); @endphp
                        @if($pendingTicketCount > 0)
                            <span class="mr-auto px-2 py-0.5 bg-rose-100 text-rose-600 rounded-lg text-[10px] font-black">{{ $pendingTicketCount }}</span>
                        @endif
                    </a>
                    @endif
                    @if($canStaffAccounts)
                    <a href="{{ route('admin.staff.index') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/staff*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('مهام الموظفين') }}</span>
                    </a>
                    @endif
                    @if($canFinance)
                    <a href="{{ route('admin.finance.index') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/finance*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('الإدارة المالية') }}</span>
                    </a>
                    @endif
                    @if($canAdmins)
                    <a href="/admin/admins" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/admins*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('المدراء') }}</span>
                    </a>
                    @endif
                    @if($canAdmins)
                    <a href="{{ url('/admin/settings') }}"
                       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/settings*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('الإعدادات') }}</span>
                    </a>
                    <a href="{{ route('admin.privacy-policy.edit') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-lg font-bold text-sm transition-all {{ request()->is('admin/privacy-policy*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                        <span>{{ __('سياسات الخصوصية') }}</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            <div class="pt-3 mt-3 border-t border-slate-100 space-y-1.5">
            @if(auth()->user()->isSuperAdmin() || in_array('students', auth()->user()->permissions ?? []))
                <a href="{{ route('admin.verifications.index') }}" class="group flex items-center gap-4 px-4 py-3.5 rounded-xl font-bold text-sm transition-all {{ request()->is('admin/verifications*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}"><svg class="w-5 h-5 shrink-0 opacity-70" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm4 3h8m-8 4h8m-8 4h4"/></svg>{{ __('توثيق حسابات الطلاب') }}</a>
            @endif
            @if(auth()->user()->isSuperAdmin() || in_array('ai-manage', auth()->user()->permissions ?? []))
                <a href="{{ route('admin.ai.index') }}" class="group flex items-center gap-4 px-4 py-3.5 rounded-xl font-bold text-sm transition-all {{ request()->is('admin/ai*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}"><svg class="w-5 h-5 shrink-0 opacity-70" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm4 3h8m-8 4h8m-8 4h4"/></svg>{{ __('إدارة المساعد الذكي') }}</a>
            @endif
            @if(auth()->user()->isSuperAdmin() || array_intersect(['project-support', 'project-review'], auth()->user()->permissions ?? []))
                <a href="{{ route('admin.projects.index') }}" class="group flex items-center gap-4 px-4 py-3.5 rounded-xl font-bold text-sm transition-all {{ request()->is('admin/project-support*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}"><svg class="w-5 h-5 shrink-0 opacity-70" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm4 3h8m-8 4h8m-8 4h4"/></svg>{{ __('دعم المشاريع') }}</a>
            @endif
            @if(auth()->user()->isSuperAdmin() || in_array('financial-support', auth()->user()->permissions ?? []))
                <a href="{{ route('admin.funds.index') }}" class="group flex items-center gap-4 px-4 py-3.5 rounded-xl font-bold text-sm transition-all {{ request()->is('admin/financial-support*') ? 'bg-gold-100 text-gold-600' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}"><svg class="w-5 h-5 shrink-0 opacity-70" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm4 3h8m-8 4h8m-8 4h4"/></svg>{{ __('الدعم المالي') }}</a>
            @endif
            </div>

            @php $linkedStaffAccount = \App\Models\StaffMember::where('linked_admin_user_id', auth()->id())->where('status', 'active')->first(); @endphp
            @if($linkedStaffAccount)
            <form method="POST" action="{{ route('admin.staff.bridge') }}" id="staff-bridge-form" class="hidden">@csrf</form>
            <button onclick="document.getElementById('staff-bridge-form').submit()" class="w-full group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm text-navy-800 bg-navy-100 hover:bg-navy-100/70 transition-all mt-4">
                <svg class="w-5 h-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>{{ __('لوحة مهامي') }}</span>
            </button>
            @endif
            <form method="POST" action="{{ route('logout') }}" id="logout-form" class="hidden">@csrf</form>
            <button onclick="document.getElementById('logout-form').submit()" class="w-full group flex items-center gap-4 px-4 py-3.5 rounded-[1.3rem] font-bold text-sm text-rose-500 hover:bg-rose-50 transition-all mt-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span>{{ __('تسجيل الخروج') }}</span>
            </button>
        </nav>

        <div class="p-6 border-t border-slate-50 bg-slate-50/30">
            <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-4 bg-white p-3 rounded-2xl shadow-sm border border-slate-100 hover:border-gold-200 transition-colors">
                <div class="w-10 h-10 bg-gold-600 rounded-xl flex items-center justify-center text-white text-sm font-black uppercase overflow-hidden shrink-0">
                    @if(Auth::user()->avatar)
                        <img src="{{ Auth::user()->avatar }}" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr(Auth::user()->name ?? 'A', 0, 1) }}
                    @endif
                </div>
                <div class="truncate">
                    <p class="text-xs font-black text-slate-900 leading-none">{{ Auth::user()->name ?? 'المستخدم' }}</p>
                    <p class="text-[10px] text-slate-400 font-bold mt-1 uppercase">{{ __('إدارة عليا') }}</p>
                </div>
            </a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-h-screen lg:ms-72 transition-all">
        <header class="bg-white/80 backdrop-blur-xl border-b border-slate-100 px-8 py-4 sticky top-0 z-40 flex items-center justify-between">
            <div class="flex items-center gap-6 flex-1">
                <button @click="sidebarOpen = true" class="lg:hidden text-slate-600 p-2 hover:bg-slate-50 rounded-xl transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <form action="{{ url('/admin/search') }}" method="GET" class="relative hidden md:block w-full max-w-md">
                    <input type="text" name="q" x-model="searchQuery" placeholder="{{ __('بحث عن طالب بالاسم أو الإيميل أو المعرف #ORB...') }}"
                           class="w-full bg-slate-100 border-2 border-transparent focus:bg-white focus:border-gold-100 rounded-2xl px-11 py-2.5 text-xs font-bold transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute right-4 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </form>
            </div>

            <div class="flex items-center gap-4">
                <div class="relative">
                    <button @click="notificationsOpen = !notificationsOpen" @click.away="notificationsOpen = false"
                            class="relative p-2.5 bg-slate-50 text-slate-400 hover:text-gold-600 hover:bg-gold-100 rounded-2xl transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span class="absolute top-2.5 right-2.5 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white"></span>
                    </button>

                    <div x-show="notificationsOpen" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-4"
                         class="absolute left-0 mt-4 w-80 bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden z-[60]">
                        <div class="p-5 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
                            <span class="font-black text-xs text-slate-900 uppercase">{{ __('أحدث التنبيهات') }}</span>
                        </div>
                        <div class="max-h-96 overflow-y-auto">
                            <template x-for="n in notifications" :key="n.id">
                                <a :href="n.data.link || '#'" class="p-4 hover:bg-slate-50 transition border-b border-slate-50 block group">
                                    <div class="flex justify-between items-start">
                                        <p class="text-[11px] font-black text-slate-900 group-hover:text-gold-600 transition" x-text="n.data.title"></p>
                                        <span x-show="!n.read_at" class="w-1.5 h-1.5 bg-gold-600 rounded-full"></span>
                                    </div>
                                    <p class="text-[10px] font-bold text-slate-400 mt-1" x-text="n.data.body"></p>
                                    <p class="text-[9px] text-gold-400 mt-2 font-black uppercase" x-text="n.created_at_human"></p>
                                </a>
                            </template>
                        </div>
                        <a href="{{ url('/admin/notifications') }}" class="block p-4 text-center text-[10px] font-black text-slate-400 hover:text-gold-600 bg-slate-50/30">{{ __('عرض كافة الإشعارات') }}</a>
                    </div>
                </div>

                <div class="h-8 w-px bg-slate-100 mx-2"></div>
                <span class="text-xs font-black text-slate-800">@yield('breadcrumb')</span>
                @include('layouts.partials._language-toggle')
            </div>
        </header>

        <main class="flex-1 p-8">
            @yield('content')
        </main>
    </div>

    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 lg:hidden"></div>

<script>
function adminLayout() {
    return {
        sidebarOpen: false,
        notificationsOpen: false,
        searchQuery: '',
        notifications: [],
        fetchNotifications() {
            fetch('/admin/notifications/latest')
                .then(res => res.json())
                .then(data => { this.notifications = data; })
                .catch(() => {});
        },
        init() {
            this.fetchNotifications();
            setInterval(() => this.fetchNotifications(), 60000);
        }
    };
}
</script>
@include('layouts.partials._deferred-translations')
</body>
</html>
