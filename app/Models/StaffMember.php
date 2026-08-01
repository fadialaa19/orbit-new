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
}
