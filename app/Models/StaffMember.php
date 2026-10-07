<?php

namespace App\Models;

use App\Traits\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class StaffMember extends Authenticatable
{
    use HasFactory, Notifiable, ResolvesImageUrl;

    protected $fillable = [
        'name',
        'email',
        'password',
        'job_title',
        'staff_role',
        'status',
        'avatar',
        'linked_admin_user_id',
        'last_seen_at',
        'custom_status',
        'location',
        'phone',
        'backup_phone',
        'backup_email',
        'team_bio',
        'instagram_url',
        'facebook_url',
        'telegram_url',
        'twitter_url',
        'linkedin_url',
        'whatsapp_url',
        'show_on_site',
        'can_access_archive',
        'can_access_tickets',
        'balance',
    ];

    /**
     * الحقول اللي بتتحول لـ "سجل مشترك حي" مع حساب الأدمن المرتبط
     * (linked_admin_user_id): لما يكون الحساب مرتبطاً، هاي الحقول تُقرأ
     * دايماً من حساب الأدمن نفسه (وليس من عمود StaffMember الخاص بيها) حتى
     * ما يضطر نفس الشخص يعبّي بياناته مرتين ولا تختلف نسختين عن بعض. الكتابة
     * (التحديث) تُدار من الكنترولر (StaffProfileController) اللي بيوجّه
     * الحفظ لحساب الأدمن مباشرة لما يكون الحساب مرتبطاً.
     */
    private const LINKED_PROFILE_FIELDS = [
        'name', 'team_bio', 'whatsapp_url', 'instagram_url', 'facebook_url', 'telegram_url', 'linkedin_url', 'twitter_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_seen_at' => 'datetime',
            'show_on_site' => 'boolean',
            'can_access_archive' => 'boolean',
            'can_access_tickets' => 'boolean',
            'balance' => 'decimal:2',
        ];
    }

    public function getAvatarAttribute(?string $value): ?string
    {
        if ($this->linked_admin_user_id) {
            return $this->linkedAdmin?->avatar;
        }

        return $this->resolveImageUrl($value);
    }

    public function getNameAttribute(?string $value): ?string
    {
        if ($this->linked_admin_user_id) {
            return $this->linkedAdmin?->name ?? $value;
        }

        return $value;
    }

    public function getTeamBioAttribute(?string $value): ?string
    {
        return $this->linked_admin_user_id ? $this->linkedAdmin?->team_bio : $value;
    }

    public function getWhatsappUrlAttribute(?string $value): ?string
    {
        return $this->linked_admin_user_id ? $this->linkedAdmin?->whatsapp_url : $value;
    }

    public function getInstagramUrlAttribute(?string $value): ?string
    {
        return $this->linked_admin_user_id ? $this->linkedAdmin?->instagram_url : $value;
    }

    public function getFacebookUrlAttribute(?string $value): ?string
    {
        return $this->linked_admin_user_id ? $this->linkedAdmin?->facebook_url : $value;
    }

    public function getTelegramUrlAttribute(?string $value): ?string
    {
        return $this->linked_admin_user_id ? $this->linkedAdmin?->telegram_url : $value;
    }

    public function getLinkedinUrlAttribute(?string $value): ?string
    {
        return $this->linked_admin_user_id ? $this->linkedAdmin?->linkedin_url : $value;
    }

    public function getTwitterUrlAttribute(?string $value): ?string
    {
        return $this->linked_admin_user_id ? $this->linkedAdmin?->twitter_url : $value;
    }

    /**
     * هل هاي البيانات (النبذة، الصورة، روابط التواصل) مُدارة من حساب أدمن
     * مرتبط؟ تُستخدم بالواجهة لتعطيل حقول الإدخال وتوضيح مصدر البيانات.
     */
    public function hasLinkedProfile(): bool
    {
        return (bool) $this->linked_admin_user_id;
    }

    /**
     * "متصل الآن" لو آخر ظهور خلال آخر دقيقتين - نفس فكرة heartbeat بسيطة
     * بدل نظام presence حقيقي عبر WebSocket.
     */
    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at && $this->last_seen_at->gt(now()->subMinutes(2));
    }

    public function isManager(): bool
    {
        if ($this->linked_admin_user_id) {
            $admin = $this->linkedAdmin;
            return $admin && $admin->status === 'active' && ($admin->isSuperAdmin() || in_array('staff-tasks-manage', $admin->permissions ?? [], true));
        }
        return $this->staff_role === 'manager';
    }

    public function isMonitor(): bool
    {
        return $this->staff_role === 'monitor';
    }

    /**
     * المدير عنده صلاحيات المراقب تلقائياً (يشوف لوحة الأداء) بالإضافة
     * لصلاحية تعيين واعتماد المهام.
     */
    public function canViewPerformance(): bool
    {
        return $this->isManager() || $this->isMonitor();
    }

    /**
     * المدير يملك وصولاً كاملاً للأرشيف تلقائياً؛ أي موظف عادي إما يملك
     * صلاحية can_access_archive العامة (القديمة - عرض كل شي)، أو تمت
     * مشاركة فولدر واحد ع الأقل معه صراحة (النمط الجديد على طراز Drive).
     */
    public function canAccessArchive(): bool
    {
        return $this->isManager()
            || $this->can_access_archive
            || $this->hasArchiveManagePermissionViaAdmin()
            || $this->archiveFolderPermissions()->where('can_view', true)->exists();
    }

    /**
     * إدارة الأرشيف بالكامل (إنشاء/تعديل الفولدرات، مشاركتها، تعديل/حذف أي
     * مستند بأي فولدر) محصورة بالمدير، أو بأي أدمن مُنح صلاحية
     * "archive-manage" الجديدة من صفحة المدراء (عبر حسابه الموظف المرتبط).
     */
    public function canManageArchive(): bool
    {
        return $this->isManager() || $this->hasArchiveManagePermissionViaAdmin();
    }

    private function hasArchiveManagePermissionViaAdmin(): bool
    {
        if (!$this->linked_admin_user_id) {
            return false;
        }

        $admin = $this->linkedAdmin;

        return $admin && ($admin->role === 'super_admin' || in_array('archive-manage', $admin->permissions ?? []));
    }

    public function archiveFolderPermissions()
    {
        return $this->hasMany(ArchiveFolderPermission::class);
    }

    public function canViewFolder(ArchiveCategory $folder): bool
    {
        if ($this->canManageArchive() || $this->can_access_archive) {
            return true;
        }

        return (bool) $folder->permissionFor($this)?->can_view;
    }

    public function canAddToFolder(ArchiveCategory $folder): bool
    {
        return $this->canManageArchive() || (bool) $folder->permissionFor($this)?->can_add;
    }

    public function canEditInFolder(ArchiveCategory $folder): bool
    {
        return $this->canManageArchive() || (bool) $folder->permissionFor($this)?->can_edit;
    }

    public function canDeleteInFolder(ArchiveCategory $folder): bool
    {
        return $this->canManageArchive() || (bool) $folder->permissionFor($this)?->can_delete;
    }

    /**
     * "الطلبات المتوفرة حالياً" (تذاكر الخدمات): المدير ومراقب الأداء يشوفوا
     * الصفحة تلقائياً (المراقب بوضع "عرض فقط" فقط زي لوحة الأداء)، وأي موظف
     * عادي يحتاج صلاحية can_access_tickets صريحة يمنحها له المدير.
     */
    public function canViewTickets(): bool
    {
        return $this->isManager() || $this->isMonitor() || $this->can_access_tickets;
    }

    /**
     * المطالبة الفعلية بتذكرة وتسليمها محصورة بالمدير أو الموظف صاحب
     * الصلاحية الصريحة - المراقب يقدر يشوف بس مش يطالب (نفس مبدأ الأرشيف).
     */
    public function canClaimTickets(): bool
    {
        return $this->isManager() || $this->can_access_tickets;
    }

    public function assignedTasks()
    {
        return $this->hasMany(StaffTask::class, 'assigned_to');
    }

    public function createdTasks()
    {
        return $this->hasMany(StaffTask::class, 'assigned_by');
    }

    /**
     * حساب الأدمن (على لوحة تحكم الموقع) المرتبط بهذا الموظف، لو كان نفس
     * الشخص عنده الحسابين - يُستخدم لعرض زر "لوحة مهامي" داخل لوحة الأدمن
     * بدون ما يحتاج يسجّل دخول مرتين.
     */
    public function linkedAdmin()
    {
        return $this->belongsTo(User::class, 'linked_admin_user_id');
    }

    public function notifications()
    {
        return $this->hasMany(StaffNotification::class)->latest();
    }
}
