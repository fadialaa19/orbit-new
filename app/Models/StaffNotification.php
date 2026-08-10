<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffNotification extends Model
{
    protected $fillable = [
        'staff_member_id',
        'staff_task_id',
        'link_url',
        'type',
        'title',
        'body',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function task()
    {
        return $this->belongsTo(StaffTask::class, 'staff_task_id');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public static function notify(int $staffMemberId, string $type, string $title, ?string $body = null, ?int $staffTaskId = null, ?string $linkUrl = null): self
    {
        return self::create([
            'staff_member_id' => $staffMemberId,
            'staff_task_id' => $staffTaskId,
            'link_url' => $linkUrl,
            'type' => $type,
            'title' => $title,
            'body' => $body,
        ]);
    }
}
