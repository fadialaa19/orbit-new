<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\FinanceSecurity;
use App\Services\FundWorkflow;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminAdminController extends Controller
{
    // حسابات محمية: لا يقدر أي مدير آخر (حتى مدير عام) يعدّلها أو يحذفها أو
    // يغيّر صلاحياتها أو حالتها - فقط صاحب الحساب نفسه (مسجّل دخول بنفس الإيميل).
    private const PROTECTED_ADMIN_EMAILS = ['fadialaa@gmail.com', 'khaledelhobe@gmail.com'];

    // يجب أن تطابق هذه القائمة تماماً مفاتيح systemPages بملف admins.blade.php
    // - أي صفحة/صلاحية جديدة تُضاف بالواجهة لازم تُضاف هون كمان، وإلا المدير
    // العام (اللي المفروض يملك كل الصلاحيات دايماً) رح يفقدها عند أي إضافة
    // أو تعديل لحسابه.
    private const ALL_PERMISSIONS = [
        'dashboard', 'scholarships', 'scholarships-view', 'students', 'students-edit-data',
        'students-documents', 'applications', 'support', 'communities', 'official-documents',
        'announcements', 'meets', 'contacts', 'xp', 'xp-requests', 'service-tickets', 'archive-manage', 'staff-accounts', 'export-reports', 'admins',
        'financial-reports',
        'scholarships-delete', 'scholarships-process', 'ai-manage', 'project-support', 'financial-support', 'project-review', 'project-export',
        'finance-review', 'finance-approve', 'finance-second-approve', 'finance-refund', 'finance-allocate', 'finance-evidence', 'finance-payments', 'finance-holds', 'finance-campaigns', 'finance-settings',
        'finance-spend', 'finance-impact', 'finance-publish-impact', 'finance-reconcile', 'finance-pledges', 'finance-matching', 'finance-reports',
        'staff-tasks-manage',
        'finance-donors', 'finance-audit', 'finance-receipts', 'finance-accounts', 'finance-student-campaigns', 'finance-student-limits',
    ];

    private function isProtectedFromOthers(User $admin): bool
    {
        foreach (self::PROTECTED_ADMIN_EMAILS as $protectedEmail) {
            if (strcasecmp($admin->email, $protectedEmail) === 0) {
                return auth()->id() !== $admin->id;
            }
        }

        return false;
    }

    /**
     * كل أدمن مُضاف للموقع لازم يكون عنده حساب موظف مرتبط تلقائياً (عكس
     * ذلك غير صحيح: مش كل موظف بنعمله حساب أدمن). هذا الحساب هو يلي بيوصل
     * الأدمن للوحة مهام الموظفين عبر bridgeToTasks() بدون تسجيل دخول ثانٍ،
     * وبياناته الشخصية (الصورة/النبذة/روابط التواصل) تبقى مطابقة لحساب
     * الأدمن دايماً عبر الـ accessors بموديل StaffMember.
     */
    private function ensureLinkedStaffAccount(User $admin): void
    {
        if (StaffMember::where('linked_admin_user_id', $admin->id)->exists()) {
            return;
        }

        // لو صار وفي حساب موظف قديم بنفس الإيميل (غير مرتبط بأي أدمن)، نربطه
        // بدل ما ننشئ حساب مكرر - عمود الإيميل بجدول staff_members فريد (unique).
        $existing = StaffMember::whereNull('linked_admin_user_id')->where('email', $admin->email)->first();
        if ($existing) {
            $existing->update(['linked_admin_user_id' => $admin->id]);

            return;
        }

        StaffMember::create([
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => Str::random(40),
            'job_title' => $admin->job_title,
            'staff_role' => 'manager',
            'status' => 'active',
            'linked_admin_user_id' => $admin->id,
        ]);
    }

    public function index(Request $request)
    {
        $query = User::whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin'])->where('is_hidden', false);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $admins = $query->latest()->paginate(10);

        $activeAdmins = User::whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin'])->where('is_hidden', false)->where('status', 'active')->count();
        $inactiveAdmins = User::whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin'])->where('is_hidden', false)->where('status', 'inactive')->count();

        return view('admin.admins', compact('admins', 'activeAdmins', 'inactiveAdmins'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|in:super_admin,scholarship_admin,support_admin,custom',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(self::ALL_PERMISSIONS)],
            'job_title' => 'nullable|string|max:255',
            'team_bio' => 'nullable|string|max:1000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp',
            'instagram_url' => 'nullable|url|max:500',
            'facebook_url' => 'nullable|url|max:500',
            'telegram_url' => 'nullable|url|max:500',
            'linkedin_url' => 'nullable|url|max:500',
            'whatsapp_url' => 'nullable|url|max:500',
            'twitter_url' => 'nullable|url|max:500',
        ]);

        // إذا كان مدير عام، بنعطيه كل الصلاحيات تلقائياً
        $permissions = $request->role === 'super_admin'
            ? self::ALL_PERMISSIONS
            : $request->input('permissions', []);

        if ($permissions) {
            FinanceSecurity::confirm($request);
        }

        // "مخصص" مجرد خيار واجهة يعني "لا تطبّق صلاحيات افتراضية جاهزة"، وليس
        // قيمة فعلية مسموح بها في عمود role (enum). التخصيص الحقيقي يظل في
        // مصفوفة permissions أعلاه؛ نخزّن دور حقيقي فقط لعمود role.
        $role = $request->role === 'custom' ? 'scholarship_admin' : $request->role;

        // ✅ تصحيح: تم تغييرها من Admin::create إلى User::create
        $admin = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => $role,
            'permissions' => $permissions,
            'status' => 'active',
            'job_title' => $request->job_title,
            'team_bio' => $request->team_bio,
            'show_on_team' => $request->boolean('show_on_team'),
            'instagram_url' => $request->instagram_url,
            'facebook_url' => $request->facebook_url,
            'telegram_url' => $request->telegram_url,
            'linkedin_url' => $request->linkedin_url,
            'whatsapp_url' => $request->whatsapp_url,
            'twitter_url' => $request->twitter_url,
            // Admin-created accounts are trusted immediately (no self-registration
            // email-ownership check needed) — otherwise the verified.ensure
            // middleware on ticket-reply routes would lock new managers out.
            'email_verified_at' => now(),
        ]);

        if ($request->hasFile('avatar')) {
            $admin->avatar = ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
            $admin->save();
        }

        $this->ensureLinkedStaffAccount($admin);

        return redirect()->back()->with('success', __('تم إضافة المدير وتخصيص صلاحياته بنجاح'));
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        // ✅ تصحيح: تم تغييرها من Admin::findOrFail إلى User::findOrFail
        $admin = User::findOrFail($id);
        abort_unless($admin->isAdmin(), 404);

        if ($this->isProtectedFromOthers($admin)) {
            return redirect()->back()->with('error', __('هذا الحساب محمي - لا يمكن لأي مدير آخر تعديله أو تغيير صلاحياته أو حالته.'));
        }

        // إذا كان الطلب فقط لتغيير الحالة (Active/Inactive) من الجدول
        if ($request->has('status') && ! $request->has('name')) {
            $request->validate(['status' => 'required|in:active,inactive']);
            abort_if($admin->id === auth()->id() && $request->status !== 'active', 422, 'لا يمكنك تعطيل حسابك الحالي.');
            $admin->update(['status' => $request->status]);
            StaffMember::where('linked_admin_user_id', $admin->id)->update(['status' => $request->status]);

            return redirect()->back()->with('success', __('تم تغيير حالة المدير بنجاح'));
        }

        // أما إذا كان تعديل كامل البيانات والصلاحيات من المودال:
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$id,
            'role' => 'required|in:super_admin,scholarship_admin,support_admin,custom',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(self::ALL_PERMISSIONS)],
            'password' => 'nullable|string|min:6',
            'job_title' => 'nullable|string|max:255',
            'team_bio' => 'nullable|string|max:1000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp',
            'instagram_url' => 'nullable|url|max:500',
            'facebook_url' => 'nullable|url|max:500',
            'telegram_url' => 'nullable|url|max:500',
            'linkedin_url' => 'nullable|url|max:500',
            'whatsapp_url' => 'nullable|url|max:500',
            'twitter_url' => 'nullable|url|max:500',
        ]);

        $permissions = $request->role === 'super_admin'
            ? self::ALL_PERMISSIONS
            : $request->input('permissions', []);

        $oldPermissions = $admin->permissions ?? [];
        $oldSorted = $oldPermissions;
        $newSorted = $permissions;
        sort($oldSorted);
        sort($newSorted);
        $permissionsChanged = $oldSorted !== $newSorted || ($request->role === 'super_admin' && $admin->role !== 'super_admin') || ($admin->role === 'super_admin' && $request->role !== 'super_admin');
        if ($permissionsChanged) {
            FinanceSecurity::confirm($request);
        }

        // "مخصص" خيار واجهة فقط، مش قيمة صالحة في عمود role (enum) - راجع نفس الشرح في store()
        $role = $request->role === 'custom' ? 'scholarship_admin' : $request->role;

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $role,
            'permissions' => $permissions,
            'job_title' => $request->job_title,
            'team_bio' => $request->team_bio,
            'show_on_team' => $request->boolean('show_on_team'),
            'instagram_url' => $request->instagram_url,
            'facebook_url' => $request->facebook_url,
            'telegram_url' => $request->telegram_url,
            'linkedin_url' => $request->linkedin_url,
            'whatsapp_url' => $request->whatsapp_url,
            'twitter_url' => $request->twitter_url,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('avatar')) {
            if ($admin->getRawOriginal('avatar')) {
                Storage::disk('public')->delete($admin->getRawOriginal('avatar'));
            }
            $data['avatar'] = ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
        }

        $oldRole = $admin->role;
        DB::transaction(function () use ($admin, $data, $permissionsChanged, $oldPermissions, $oldRole, $permissions, $role) {
            $admin->update($data);
            if ($permissionsChanged) {
                FundWorkflow::audit('admin_permissions_changed', 'user', $admin->id, ['permissions' => $oldPermissions, 'role' => $oldRole], ['permissions' => $permissions, 'role' => $role]);
            }
        });

        $this->ensureLinkedStaffAccount($admin);

        return redirect()->back()->with('success', __('تم تحديث بيانات وصلاحيات المدير بنجاح'));
    }

    public function destroy(User $admin)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        abort_unless($admin->isAdmin(), 404);
        if (auth()->id() === $admin->id) {
            return redirect()->back()->with('error', __('لا يمكنك حذف حسابك الشخصي!'));
        }

        if ($this->isProtectedFromOthers($admin)) {
            return redirect()->back()->with('error', __('هذا الحساب محمي - لا يمكن لأي مدير آخر حذفه.'));
        }

        StaffMember::where('linked_admin_user_id', $admin->id)->update(['status' => 'inactive']);
        $admin->delete();

        return redirect()->back()->with('success', __('تم حذف المدير بنجاح'));
    }
}
