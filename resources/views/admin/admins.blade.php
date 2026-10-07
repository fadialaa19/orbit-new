@extends('layouts.admin')

@section('title', __('إدارة المدراء'))
@section('breadcrumb', __('المدراء والصلاحيات'))

@section('content')
{{-- منع وميض عناصر Alpine --}}
<style>[x-cloak] { display: none !important; }</style>

<div x-data="{ 
    addModal: false, 
    editModal: false, 
    currentAdmin: {},
    
    // 1️⃣ تم تحديث الصفحات لتطابق الباك إند تماماً
    systemPages: [
        { key: 'dashboard', name: 'الرئيسية والإحصائيات', icon: '📊', color: 'indigo' },
        { key: 'scholarships', name: 'إدارة المنح الدراسية (إضافة وتعديل)', icon: '🎓', color: 'emerald' },
        { key: 'scholarships-delete', name: 'حذف المنح الدراسية', icon: '🗑️', color: 'rose' },
        { key: 'scholarships-process', name: 'إدارة آلية التقديم المدفوعة', icon: '🔐', color: 'emerald' },
        { key: 'ai-manage', name: 'إدارة تعليمات المساعد الذكي', icon: '🤖', color: 'emerald' },
        { key: 'project-review', name: 'مراجعة المشاريع المعينة فقط', icon: '👁️', color: 'emerald' },
        { key: 'project-export', name: 'تصدير طلبات المشاريع', icon: '📊', color: 'emerald' },
        { key: 'project-support', name: 'إدارة دعم المشاريع', icon: '💡', color: 'emerald' },
        { key: 'financial-support', name: 'إدارة الدعم المالي', icon: '💳', color: 'emerald' },
        { key: 'staff-tasks-manage', name: 'إدارة مهام الموظفين', icon: '📋', color: 'violet' },
        { key: 'finance-accounts', name: 'إدارة حسابات الاستلام المالي', icon: '🏦', color: 'emerald' },
        { key: 'finance-student-campaigns', name: 'مراجعة وإدارة حملات الطلاب', icon: '🎓', color: 'emerald' },
        { key: 'finance-student-limits', name: 'استثناءات حدود حملات الطلاب', icon: '⚙️', color: 'emerald' },
        { key: 'finance-review', name: 'مراجعة التبرعات', icon: '🔎', color: 'emerald' },
        { key: 'finance-approve', name: 'اعتماد التبرعات', icon: '✅', color: 'emerald' },
        { key: 'finance-second-approve', name: 'الموافقة المالية الثانية', icon: '✅', color: 'emerald' },
        { key: 'finance-refund', name: 'تسجيل الاسترداد', icon: '↩️', color: 'emerald' },
        { key: 'finance-allocate', name: 'تخصيص الدعم', icon: '📊', color: 'emerald' },
        { key: 'finance-evidence', name: 'إثباتات التحويل', icon: '📎', color: 'emerald' },
        { key: 'finance-payments', name: 'إدارة طرق الدفع', icon: '💳', color: 'emerald' },
        { key: 'finance-holds', name: 'تجميد العمليات المالية', icon: '🔒', color: 'emerald' },
        { key: 'finance-campaigns', name: 'إدارة الحملات المالية', icon: '📣', color: 'emerald' },
        { key: 'finance-settings', name: 'إعدادات الدعم المالي', icon: '⚙️', color: 'emerald' },
        { key: 'finance-spend', name: 'تسجيل صرف الدعم', icon: '💳', color: 'emerald' },
        { key: 'finance-impact', name: 'توثيق أثر الدعم', icon: '📎', color: 'emerald' },
        { key: 'finance-publish-impact', name: 'نشر أثر الدعم', icon: '📣', color: 'emerald' },
        { key: 'finance-reconcile', name: 'التسويات المالية', icon: '📊', color: 'emerald' },
        { key: 'finance-pledges', name: 'التعهدات', icon: '📊', color: 'emerald' },
        { key: 'finance-matching', name: 'مساهمات المطابقة', icon: '📊', color: 'emerald' },
        { key: 'finance-reports', name: 'تصدير تقارير الدعم المالي', icon: '📊', color: 'emerald' },
        { key: 'finance-donors', name: 'إدارة الداعمين والشركاء', icon: '📊', color: 'emerald' },
        { key: 'finance-audit', name: 'عرض وتصدير سجل التدقيق المالي', icon: '📊', color: 'emerald' },
        { key: 'finance-receipts', name: 'إبطال وإعادة إصدار الإيصالات', icon: '📊', color: 'emerald' },
        { key: 'scholarships-view', name: 'عرض تفاصيل المنح فقط (بدون تعديل)', icon: '👁️', color: 'emerald' },
        { key: 'students', name: 'إدارة الطلاب', icon: '👨‍🎓', color: 'blue' },
        { key: 'students-edit-data', name: 'تعديل بيانات الطالب الكاملة (شخصية وتعليمية وصورة)', icon: '✏️', color: 'blue' },
        { key: 'students-documents', name: 'رفع وإدارة مستندات الطلاب', icon: '📎', color: 'blue' },
        { key: 'applications', name: 'طلبات التقديم والعمليات', icon: '📥', color: 'amber' },
        { key: 'support', name: 'الدعم الفني والرسائل', icon: '💬', color: 'purple' },
        { key: 'communities', name: 'إدارة المجتمعات', icon: '👥', color: 'teal' },
        { key: 'official-documents', name: 'طلبات الأوراق الرسمية', icon: '📄', color: 'cyan' },
        { key: 'announcements', name: 'لوحة الإعلانات', icon: '📢', color: 'orange' },
        { key: 'meets', name: 'اللقاءات الإرشادية والحجوزات', icon: '🎥', color: 'orange' },
        { key: 'contacts', name: 'رسائل اتصل بنا والآراء', icon: '✉️', color: 'rose' },
        { key: 'xp', name: 'التحكم بنقاط XP للطلاب', icon: '🎮', color: 'gold' },
        { key: 'xp-requests', name: 'طلبات استبدال نقاط XP (متجر الخدمات)', icon: '🛍️', color: 'gold' },
        { key: 'service-tickets', name: 'تذاكر خدمات الطلاب (تقديمات/سير ذاتية/خطابات)', icon: '🎫', color: 'indigo' },
        { key: 'archive-manage', name: 'إدارة كاملة لفولدرات الأرشيف ومشاركتها', icon: '🗂️', color: 'teal' },
        { key: 'staff-accounts', name: 'إدارة حسابات نظام مهام الموظفين', icon: '🧑‍💼', color: 'indigo' },
        { key: 'export-reports', name: 'تصدير تقرير بيانات الطلاب الكامل', icon: '📤', color: 'lime' },
        { key: 'financial-reports', name: 'الإدارة المالية والميزانية (إيرادات، مصاريف، تقارير)', icon: '💰', color: 'emerald' },
        { key: 'admins', name: 'إدارة المدراء والصلاحيات والإعدادات', icon: '🔐', color: 'slate' }
    ],

    // 2️⃣ تصحيح المسميات الافتراضية للأدوار لتطابق الـ keys بالكتب تماماً
    roleDefaults: {
        super_admin: ['dashboard', 'scholarships', 'scholarships-view', 'students', 'students-edit-data', 'students-documents', 'applications', 'support', 'communities', 'official-documents', 'announcements', 'contacts', 'meets', 'xp', 'xp-requests', 'service-tickets', 'archive-manage', 'staff-accounts', 'export-reports', 'financial-reports', 'admins'],
        scholarship_admin: ['dashboard', 'scholarships', 'students', 'applications'],
        support_admin: ['dashboard', 'scholarships-view', 'support', 'communities', 'official-documents', 'announcements', 'meets', 'contacts']
    },

    // الصلاحيات المحددة تلقائياً عند فتح الواجهة لأول مرة (أو المحتفظ بها بعد فشل التحقق)
    addRole: @js(old('form_name') === 'add' ? old('role', 'super_admin') : 'super_admin'),
    addPermissions: @js(old('form_name') === 'add' ? old('permissions', ['dashboard', 'scholarships', 'scholarships-view', 'students', 'students-edit-data', 'students-documents', 'applications', 'support', 'communities', 'official-documents', 'announcements', 'contacts', 'meets', 'xp', 'xp-requests', 'service-tickets', 'archive-manage', 'staff-accounts', 'export-reports', 'financial-reports', 'admins']) : ['dashboard', 'scholarships', 'scholarships-view', 'students', 'students-edit-data', 'students-documents', 'applications', 'support', 'communities', 'official-documents', 'announcements', 'contacts', 'meets', 'xp', 'xp-requests', 'service-tickets', 'archive-manage', 'staff-accounts', 'export-reports', 'financial-reports', 'admins']),
    
    // دالة لتحديث الصلاحيات تلقائياً عند تغيير الدور في الإضافة
    updateAddPermissions() {
        this.addPermissions = this.roleDefaults[this.addRole] ? [...this.roleDefaults[this.addRole]] : [];
    }
}" x-init="
    addModal = {{ $errors->any() && old('form_name') === 'add' ? 'true' : 'false' }};
    @if($errors->any() && old('form_name') === 'edit')
        editModal = true;
        currentAdmin = {
            id: {{ (int) old('id') }},
            name: @js(old('name')),
            email: @js(old('email')),
            role: @js(old('role')),
            permissions: @js(old('permissions', [])),
            job_title: @js(old('job_title')),
            team_bio: @js(old('team_bio')),
            show_on_team: @js(old('show_on_team', true)),
            instagram_url: @js(old('instagram_url')),
            facebook_url: @js(old('facebook_url')),
            telegram_url: @js(old('telegram_url')),
            linkedin_url: @js(old('linkedin_url'))
        };
    @endif
" class="max-w-full mx-auto space-y-6">

    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-emerald-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
            {{ __(session('success')) }}
        </div>
    @endif

    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] min-w-[300px] p-4 bg-rose-500 text-white rounded-2xl font-black text-sm shadow-2xl flex items-center justify-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
            {{ __(session('error')) }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border-2 border-rose-200 text-rose-700 rounded-2xl p-4 font-bold text-sm space-y-1">
            <p class="font-black">{{ __('تعذّر حفظ البيانات، الرجاء تصحيح الآتي:') }}</p>
            <ul class="list-disc mr-5 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">{{ __('المدراء والصلاحيات') }}</h1>
            <p class="text-xs font-bold text-slate-400 mt-1">{{ __('التحكم في وصول الموظفين وتخصيص صفحات العمل بدقة') }}</p>
        </div>
        <div class="flex gap-2">
            <button @click="addModal = true" class="bg-gold-600 text-white px-5 py-2.5 rounded-xl font-black text-xs hover:bg-gold-700 shadow-lg shadow-gold-100 transition-all">
                {{ __('+ إضافة مدير جديد وصلاحياته') }}
            </button>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-50 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-50/30">
            <div class="flex items-center gap-4">
                <h3 class="text-sm font-black text-slate-800">{{ __('قائمة الفريق') }} <span class="text-gold-500 mr-1">({{ $admins->total() }})</span></h3>
                <div class="h-4 w-[1px] bg-slate-200"></div>
                <div class="flex gap-2">
                    <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md">{{ $activeAdmins }} {{ __('نشط') }}</span>
                    <span class="text-[10px] font-black text-slate-400 bg-white border border-slate-100 px-2 py-0.5 rounded-md">{{ $inactiveAdmins }} {{ __('معطل') }}</span>
                </div>
            </div>
            <form action="{{ route('admin.admins.index') }}" method="GET" class="relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('البحث عن مدير...') }}" class="bg-white border border-slate-200 rounded-xl py-2 pr-10 pl-4 text-xs font-bold focus:border-gold-500 outline-none w-full md:w-64">
                <svg class="w-4 h-4 text-slate-400 absolute right-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" stroke-width="2"/></svg>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ __('الهوية') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ __('الدور الوظيفي') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ __('الصفحات المسموحة') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">{{ __('الحالة') }}</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-left">{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($admins as $admin)
                    <tr class="hover:bg-slate-50/80 transition-all group">
                        <td class="px-6 py-5">
                            <div class="flex items-center gap-3">
                                <img src="{{ $admin->avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($admin->name) . '&background=6366f1&color=fff' }}" class="w-10 h-10 rounded-xl shadow-sm object-cover">
                                <div>
                                    <p class="text-xs font-black text-slate-800">{{ $admin->name }}</p>
                                    <p class="text-[10px] font-bold text-slate-400">{{ $admin->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            @php
                                $roles = [
                                    'super_admin' => ['المدير العام', 'gold'],
                                    'scholarship_admin' => ['مدير المنح', 'emerald'],
                                    'support_admin' => ['الدعم الفني', 'orange']
                                ];
                                $roleInfo = $roles[$admin->role] ?? ['موظف مخصص', 'slate'];
                            @endphp
                            <span class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-{{ $roleInfo[1] }}-50 text-{{ $roleInfo[1] }}-600 border border-{{ $roleInfo[1] }}-100">
                                {{ $roleInfo[0] }}
                            </span>
                        </td>
                        {{-- عرض كروت الصفحات التي يمتلك الصلاحية لدخولها --}}
                        <td class="px-6 py-5">
                            <div class="flex flex-wrap gap-1 max-w-xs">
                                @if($admin->role === 'super_admin')
                                    <span class="text-[9px] font-black bg-slate-900 text-white px-2 py-0.5 rounded-md">{{ __('كل صلاحيات النظام 👑') }}</span>
                                @else
                                    {{-- فحص مصفوفة الصلاحيات --}}
                                    @if($admin->permissions && is_array($admin->permissions))
                                        @php
                                            // المصفوفة المحدثة التي تحول الكلمات المفتاحية إلى مسميات عربية مفهومة
                                            $labels = [
                                                'dashboard' => 'الرئيسية',
                                                'scholarships' => 'المنح',
                                                'scholarships-view' => 'عرض المنح',
                                                'students' => 'الطلاب',
                                                'students-edit-data' => 'تعديل بيانات الطالب',
                                                'students-documents' => 'مستندات الطلاب',
                                                'applications' => 'الطلبات',
                                                'support' => 'الدعم',
                                                'communities' => 'المجتمعات',
                                                'official-documents' => 'الأوراق الرسمية',
                                                'announcements' => 'الإعلانات',
                                                'meets' => 'اللقاءات الإرشادية',
                                                'contacts' => 'اتصل بنا',
                                                'xp' => 'نقاط XP',
                                                'xp-requests' => 'طلبات استبدال XP',
                                                'service-tickets' => 'تذاكر الخدمات',
                                                'archive-manage' => 'إدارة الأرشيف',
                                                'staff-accounts' => 'حسابات الموظفين',
                                                'export-reports' => 'تصدير التقارير',
                                                'financial-reports' => 'الإدارة المالية',
                                                'admins' => 'الصلاحيات'
                                            ];
                                        @endphp

                                        @foreach($admin->permissions as $perm)
                                            <span class="text-[9px] font-bold bg-slate-50 border border-slate-100 text-slate-600 px-2 py-0.5 rounded-md">
                                                {{ $labels[$perm] ?? $perm }}
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="text-[9px] text-slate-400">{{ __('لا توجد صفحات محددة') }}</span>
                                    @endif
                                @endif
                            </div>
                        </td>
                        @php
                            // حساب محمي: لا يقدر أي مدير غير صاحبه يعدله أو يحذفه أو يغيّر حالته
                            // (نفس الحماية المطبّقة بالباك إند AdminAdminController).
                            $isProtectedFromMe = in_array(strtolower($admin->email), ['fadialaa@gmail.com', 'khaledelhobe@gmail.com'], true) && auth()->id() !== $admin->id;
                        @endphp
                        <td class="px-6 py-5">
                            <div class="flex justify-center">
                                @if($isProtectedFromMe)
                                    <span class="relative inline-flex items-center opacity-40 cursor-not-allowed" title="{{ __('حساب محمي') }}">
                                        <div class="w-7 h-4 {{ $admin->status === 'active' ? 'bg-emerald-500' : 'bg-slate-200' }} rounded-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-3 after:w-3 {{ $admin->status === 'active' ? 'after:translate-x-3' : '' }}"></div>
                                    </span>
                                @else
                                <form action="{{ route('admin.admins.update', $admin->id) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $admin->status === 'active' ? 'inactive' : 'active' }}">
                                    <button type="submit" class="relative inline-flex items-center cursor-pointer">
                                        <div class="w-7 h-4 {{ $admin->status === 'active' ? 'bg-emerald-500' : 'bg-slate-200' }} rounded-full transition-all after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-3 after:w-3 after:transition-all {{ $admin->status === 'active' ? 'after:translate-x-3' : '' }}"></div>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-5 text-left">
                            <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                @if($isProtectedFromMe)
                                    <span class="p-2 text-slate-300" title="{{ __('حساب محمي - لا يمكن لأي مدير آخر تعديله أو حذفه') }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    </span>
                                @else
                                {{-- زر التعديل المطور --}}
                                <button @click="currentAdmin = {{ json_encode($admin) }}; editModal = true;"
                                        class="p-2 text-slate-400 hover:text-gold-600 hover:bg-gold-100 rounded-lg transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" stroke-width="2.5"/></svg>
                                </button>
                                <form action="{{ route('admin.admins.destroy', $admin->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المدير؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-width="2.5"/></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-6 border-t border-slate-50">
            {{ $admins->links() }}
        </div>
    </div>

    {{-- Modal: إضافة مدير جديد --}}
    <div x-show="addModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div @click.away="addModal = false" class="bg-white rounded-[2rem] p-8 w-full max-w-lg shadow-2xl overflow-y-auto max-h-[90vh]">
            <h2 class="text-xl font-black text-slate-900 mb-6">{{ __('إضافة مدير جديد وصلاحياته') }}</h2>
            <form action="{{ route('admin.admins.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="form_name" value="add">
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase mr-2 block mb-1">{{ __('الصورة الشخصية (اختياري)') }}</label>
                    <input type="file" name="avatar" accept="image/*" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-xs font-bold outline-none file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black">
                </div>
                <input type="text" name="name" value="{{ old('form_name') === 'add' ? old('name') : '' }}" placeholder="{{ __('الاسم الكامل') }}" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                <input type="email" name="email" value="{{ old('form_name') === 'add' ? old('email') : '' }}" placeholder="{{ __('البريد الإلكتروني') }}" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                <div class="relative" x-data="{ pwShow: false }">
                    <input type="password" :type="pwShow ? 'text' : 'password'" name="password" placeholder="{{ __('كلمة المرور') }}" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full bg-slate-50 border border-slate-100 rounded-xl py-3 pl-10 pr-4 text-sm font-bold outline-none focus:border-gold-300">
                    <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 left-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                        <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>

                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase mr-2 block mb-1">{{ __('الدور الوظيفي الأساسي') }}</label>
                    <select name="role" x-model="addRole" @change="updateAddPermissions()" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none">
                        <option value="super_admin">{{ __('مدير عام (كامل الصلاحيات)') }}</option>
                        <option value="scholarship_admin">{{ __('مدير منح (صلاحيات افتراضية للمنح والطلاب)') }}</option>
                        <option value="support_admin">{{ __('دعم فني (صلاحية الدعم فقط)') }}</option>
                        <option value="custom">{{ __('مخصص (تحديد يدوي مخصص)') }}</option>
                    </select>
                </div>

                {{-- بيانات الظهور في صفحة "فريقنا" العامة بالموقع --}}
                <div class="border border-slate-100 rounded-2xl p-4 bg-slate-50/50 space-y-3">
                    <span class="text-[11px] font-black text-slate-500 block">{{ __('الظهور في صفحة "فريقنا" بالموقع الرئيسي (اختياري):') }}</span>
                    <input type="text" name="job_title" value="{{ old('form_name') === 'add' ? old('job_title') : '' }}" placeholder="{{ __('المسمى الوظيفي المعروض (مثال: مطور ويب)') }}" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                    <textarea name="team_bio" rows="2" placeholder="{{ __('نبذة تعريفية قصيرة تظهر تحت الاسم (اختياري)') }}" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">{{ old('form_name') === 'add' ? old('team_bio') : '' }}</textarea>
                    <label class="flex items-center gap-3 bg-white p-3 rounded-xl border border-slate-100 cursor-pointer select-none">
                        <input type="checkbox" name="show_on_team" value="1" {{ old('form_name') !== 'add' || old('show_on_team', true) ? 'checked' : '' }} class="rounded border-slate-200 text-gold-600 focus:ring-gold-500">
                        <span class="text-xs font-black text-slate-700">{{ __('إظهار هذا المدير في صفحة "فريقنا" بالموقع') }}</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="url" name="instagram_url" value="{{ old('form_name') === 'add' ? old('instagram_url') : '' }}" placeholder="{{ __('📸 رابط انستقرام') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="facebook_url" value="{{ old('form_name') === 'add' ? old('facebook_url') : '' }}" placeholder="{{ __('📘 رابط فيسبوك') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="telegram_url" value="{{ old('form_name') === 'add' ? old('telegram_url') : '' }}" placeholder="{{ __('✈️ رابط تيليجرام') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="linkedin_url" value="{{ old('form_name') === 'add' ? old('linkedin_url') : '' }}" placeholder="{{ __('💼 رابط لينكدإن') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="whatsapp_url" value="{{ old('form_name') === 'add' ? old('whatsapp_url') : '' }}" placeholder="{{ __('💬 رابط واتساب') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="twitter_url" value="{{ old('form_name') === 'add' ? old('twitter_url') : '' }}" placeholder="{{ __('✖️ رابط إكس (تويتر)') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                    </div>
                    <p class="text-[10px] text-slate-400">{{ __('اترك أي رابط فاضي لإخفاء أيقونته من كارد هذا المدير بصفحة "فريقنا"') }}</p>
                </div>

                {{-- لوحة التحكم بالصلاحيات التفاعلية --}}
                <div class="border border-slate-100 rounded-2xl p-4 bg-slate-50/50 space-y-3">
                    <span class="text-[11px] font-black text-slate-500 block">{{ __('تخصيص لوحات الوصول المسموحة:') }}</span>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <template x-for="page in systemPages" :key="page.key">
                            <label class="flex items-center gap-3 bg-white p-3 rounded-xl border border-slate-100 shadow-sm cursor-pointer hover:border-navy-100 transition-all select-none">
                                <input type="checkbox" name="permissions[]" :value="page.key" x-model="addPermissions" :disabled="addRole === 'super_admin'" class="rounded border-slate-200 text-gold-600 focus:ring-gold-500 disabled:opacity-50">
                                <span class="text-lg" x-text="page.icon"></span>
                                <span class="text-xs font-black text-slate-700" x-text="page.name"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <input type="hidden" name="status" value="active">
                @include('support.finance.permission-confirm')
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="flex-1 bg-slate-100 text-slate-600 py-3 rounded-xl font-black text-xs transition">{{ __('إلغاء') }}</button>
                    <button type="submit" class="flex-[2] bg-gold-600 text-white py-3 rounded-xl font-black text-xs shadow-lg hover:bg-gold-700 transition">{{ __('حفظ المدير والصلاحيات') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: تعديل مدير --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div @click.away="editModal = false" class="bg-white rounded-[2rem] p-8 w-full max-w-lg shadow-2xl overflow-y-auto max-h-[90vh]">
            <h2 class="text-xl font-black text-slate-900 mb-6">{{ __('تعديل صلاحيات وبيانات المدير') }}</h2>

            <form :action="'{{ url('admin/admins') }}/' + currentAdmin.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="form_name" value="edit">
                <input type="hidden" name="id" :value="currentAdmin.id">
                <div class="space-y-1">
                    <label class="text-[10px] font-black text-slate-400 uppercase mr-2">{{ __('الصورة الشخصية') }}</label>
                    <div class="flex items-center gap-3">
                        <img :src="currentAdmin.avatar || ('https://ui-avatars.com/api/?name=' + encodeURIComponent(currentAdmin.name || '') + '&background=6366f1&color=fff')" class="w-12 h-12 rounded-xl object-cover shadow-sm shrink-0">
                        <input type="file" name="avatar" accept="image/*" class="flex-1 bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-xs font-bold outline-none file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gold-100 file:text-gold-700 file:font-black">
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-black text-slate-400 uppercase mr-2">{{ __('الاسم') }}</label>
                    <input type="text" name="name" x-model="currentAdmin.name" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-black text-slate-400 uppercase mr-2">{{ __('البريد الإلكتروني') }}</label>
                    <input type="email" name="email" x-model="currentAdmin.email" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-black text-slate-400 uppercase mr-2">{{ __('كلمة المرور الجديدة (اتركها فارغة لعدم التغيير)') }}</label>
                    <div class="relative" x-data="{ pwShow: false }">
                        <input type="password" :type="pwShow ? 'text' : 'password'" name="password" placeholder="••••••••" minlength="6" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="w-full bg-slate-50 border border-slate-100 rounded-xl py-3 pl-10 pr-4 text-sm font-bold outline-none focus:border-gold-300">
                        <button type="button" @click="pwShow = !pwShow" tabindex="-1" class="absolute inset-y-0 left-3 flex items-center text-slate-300 hover:text-gold-600 transition-colors">
                            <svg x-show="!pwShow" x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg x-show="pwShow" x-cloak x-transition:enter="transition duration-500 [transition-timing-function:cubic-bezier(.68,-0.55,.27,1.55)]" x-transition:enter-start="opacity-0 scale-0 -rotate-180" x-transition:enter-end="opacity-100 scale-100 rotate-0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 012.132-3.411m3.132-2.507A9.958 9.958 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-1.563 3.029M3 3l18 18"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] font-black text-slate-400 uppercase mr-2">{{ __('الدور الوظيفي') }}</label>
                    <select name="role" x-model="currentAdmin.role" @change="currentAdmin.permissions = roleDefaults[currentAdmin.role] ? [...roleDefaults[currentAdmin.role]] : currentAdmin.permissions" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none">
                        <option value="super_admin">{{ __('مدير عام') }}</option>
                        <option value="scholarship_admin">{{ __('مدير منح') }}</option>
                        <option value="support_admin">{{ __('دعم فني') }}</option>
                        <option value="custom">{{ __('مخصص') }}</option>
                    </select>
                </div>

                {{-- بيانات الظهور في صفحة "فريقنا" العامة بالموقع --}}
                <div class="border border-slate-100 rounded-2xl p-4 bg-slate-50/50 space-y-3">
                    <span class="text-[11px] font-black text-slate-500 block">{{ __('الظهور في صفحة "فريقنا" بالموقع الرئيسي (اختياري):') }}</span>
                    <input type="text" name="job_title" x-model="currentAdmin.job_title" placeholder="{{ __('المسمى الوظيفي المعروض (مثال: مطور ويب)') }}" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300">
                    <textarea name="team_bio" x-model="currentAdmin.team_bio" rows="2" placeholder="{{ __('نبذة تعريفية قصيرة تظهر تحت الاسم (اختياري)') }}" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-3 text-sm font-bold outline-none focus:border-gold-300"></textarea>
                    <label class="flex items-center gap-3 bg-white p-3 rounded-xl border border-slate-100 cursor-pointer select-none">
                        <input type="checkbox" name="show_on_team" value="1" x-model="currentAdmin.show_on_team" class="rounded border-slate-200 text-gold-600 focus:ring-gold-500">
                        <span class="text-xs font-black text-slate-700">{{ __('إظهار هذا المدير في صفحة "فريقنا" بالموقع') }}</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="url" name="instagram_url" x-model="currentAdmin.instagram_url" placeholder="{{ __('📸 رابط انستقرام') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="facebook_url" x-model="currentAdmin.facebook_url" placeholder="{{ __('📘 رابط فيسبوك') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="telegram_url" x-model="currentAdmin.telegram_url" placeholder="{{ __('✈️ رابط تيليجرام') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="linkedin_url" x-model="currentAdmin.linkedin_url" placeholder="{{ __('💼 رابط لينكدإن') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="whatsapp_url" x-model="currentAdmin.whatsapp_url" placeholder="{{ __('💬 رابط واتساب') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                        <input type="url" name="twitter_url" x-model="currentAdmin.twitter_url" placeholder="{{ __('✖️ رابط إكس (تويتر)') }}" dir="ltr" class="w-full bg-white border border-slate-100 rounded-xl px-4 py-2.5 text-xs font-bold outline-none focus:border-gold-300 text-left">
                    </div>
                    <p class="text-[10px] text-slate-400">{{ __('اترك أي رابط فاضي لإخفاء أيقونته من كارد هذا المدير بصفحة "فريقنا"') }}</p>
                </div>

                {{-- لوحة التحكم بالصلاحيات التفاعلية للتعديل --}}
                <div class="border border-slate-100 rounded-2xl p-4 bg-slate-50/50 space-y-3">
                    <span class="text-[11px] font-black text-slate-500 block">{{ __('تعديل الصفحات المسموح فتحها للآدمن:') }}</span>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <template x-for="page in systemPages" :key="page.key">
                            <label class="flex items-center gap-3 bg-white p-3 rounded-xl border border-slate-100 shadow-sm cursor-pointer hover:border-navy-100 transition-all select-none">
                                {{-- نقوم بفحص مصفوفة الـ permissions الخاصة بالمسؤول الحالي المختار عبر الـ Alpine --}}
                                <input type="checkbox" name="permissions[]" :value="page.key"
                                       :checked="currentAdmin.role === 'super_admin' || (currentAdmin.permissions && currentAdmin.permissions.includes(page.key))"
                                       @change="
                                            if(!currentAdmin.permissions) currentAdmin.permissions = [];
                                            if($el.checked) {
                                                if(!currentAdmin.permissions.includes(page.key)) currentAdmin.permissions.push(page.key);
                                            } else {
                                                currentAdmin.permissions = currentAdmin.permissions.filter(p => p !== page.key);
                                            }
                                       "
                                       :disabled="currentAdmin.role === 'super_admin'" 
                                       class="rounded border-slate-200 text-gold-600 focus:ring-gold-500 disabled:opacity-50">
                                <span class="text-lg" x-text="page.icon"></span>
                                <span class="text-xs font-black text-slate-700" x-text="page.name"></span>
                            </label>
                        </template>
                    </div>
                </div>

                @include('support.finance.permission-confirm')
                <div class="pt-4 flex gap-2">
                    <button type="button" @click="editModal = false" class="flex-1 bg-slate-100 text-slate-600 py-3 rounded-xl font-black text-xs transition">{{ __('إلغاء') }}</button>
                    <button type="submit" class="flex-[2] bg-slate-900 text-white py-3 rounded-xl font-black text-xs shadow-lg hover:bg-gold-600 transition">{{ __('تحديث البيانات والصلاحيات') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endsection
