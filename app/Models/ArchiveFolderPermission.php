<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchiveFolderPermission extends Model
{
    protected $fillable = [
        'archive_category_id',
        'staff_member_id',
        'can_view',
        'can_edit',
        'can_add',
        'can_delete',
    ];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_edit' => 'boolean',
            'can_add' => 'boolean',
            'can_delete' => 'boolean',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(ArchiveCategory::class, 'archive_category_id');
    }

    public function staffMember()
    {
        return $this->belongsTo(StaffMember::class);
    }
}
