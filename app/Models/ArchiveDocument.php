<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchiveDocument extends Model
{
    protected $fillable = [
        'title',
        'category_id',
        'staff_member_id',
        'archived_by',
        'file_path',
        'external_link',
        'worked_at',
        'rating',
        'rating_note',
        'source_task_id',
    ];

    protected function casts(): array
    {
        return [
            'worked_at' => 'date',
            'rating' => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(ArchiveCategory::class, 'category_id');
    }

    public function staffMember()
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }

    public function archivedBy()
    {
        return $this->belongsTo(StaffMember::class, 'archived_by');
    }

    public function sourceTask()
    {
        return $this->belongsTo(StaffTask::class, 'source_task_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? \Storage::disk('public')->url($this->file_path) : null;
    }
}
