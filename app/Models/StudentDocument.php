<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'label',
        'file_path',
        'storage_disk',
        'status',
        'admin_note',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getUrlAttribute(): string
    {
        return route(request()->is('api/*') ? 'api.mobile.documents.download' : 'student-documents.download', $this);
    }

    public function disk() { return $this->storage_disk === 'support_private' ? \App\Services\PrivateSupportStorage::disk() : \Storage::disk('public'); }
}
