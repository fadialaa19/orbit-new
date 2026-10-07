<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id', 'can_edit_student', 'can_upload_student_documents',
        'title',
        'description',
        'attachment_path',
        'assigned_to',
        'assigned_by',
        'category_id',
        'service_price',
        'priority',
        'status',
        'deadline_at',
        'submitted_at',
        'approved_at',
        'submission_note',
        'submission_file',
        'submission_link',
        'rejection_reason',
        'employee_sort_order',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'can_edit_student' => 'boolean',
            'can_upload_student_documents' => 'boolean',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'service_price' => 'decimal:2',
        ];
    }

    public function assignee()
    {
        return $this->belongsTo(StaffMember::class, 'assigned_to');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function assigner()
    {
        return $this->belongsTo(StaffMember::class, 'assigned_by');
    }

    /**
     * "متأخرة" مش حالة مخزّنة، بل محسوبة لحظياً: أي مهمة تجاوزت موعدها
     * النهائي وما زالت لم تُعتمد بعد (سواء لسا ما بدأها الموظف أو سلّمها
     * وبانتظار المراجعة) تُعتبر متأخرة.
     */
    public function getIsLateAttribute(): bool
    {
        return $this->status !== 'approved' && now()->greaterThan($this->deadline_at);
    }

    public function scopeForAssignee($query, $staffMemberId)
    {
        return $query->where('assigned_to', $staffMemberId);
    }

    public function comments()
    {
        return $this->hasMany(StaffTaskComment::class)->orderBy('created_at');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? \Storage::disk('public')->url($this->attachment_path) : null;
    }

    public function category()
    {
        return $this->belongsTo(ArchiveCategory::class, 'category_id');
    }
}
