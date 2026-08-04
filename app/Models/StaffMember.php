<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class StaffMember extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'job_title',
        'staff_role',
        'status',
        'avatar',
        'linked_admin_user_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isManager(): bool
    {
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
