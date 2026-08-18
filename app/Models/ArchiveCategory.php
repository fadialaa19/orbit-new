<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchiveCategory extends Model
{
    protected $fillable = ['name', 'description', 'cover_image', 'created_by'];

    public function documents()
    {
        return $this->hasMany(ArchiveDocument::class, 'category_id');
    }

    public function permissions()
    {
        return $this->hasMany(ArchiveFolderPermission::class, 'archive_category_id');
    }

    public function creator()
    {
        return $this->belongsTo(StaffMember::class, 'created_by');
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->cover_image ? \Storage::disk('public')->url($this->cover_image) : null;
    }

    /**
     * صلاحيات موظف معيّن على هالفولدر بالذات - null يعني ما إله أي صلاحية
     * صريحة (لسا ما شارَكوه الفولدر هذا معه).
     */
    public function permissionFor(StaffMember $member): ?ArchiveFolderPermission
    {
        return $this->permissions->firstWhere('staff_member_id', $member->id);
    }
}
