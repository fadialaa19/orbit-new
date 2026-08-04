<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffDirectMessage extends Model
{
    protected $fillable = [
        'sender_id',
        'recipient_id',
        'message_text',
        'file_path',
        'is_urgent',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_urgent' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function sender()
    {
        return $this->belongsTo(StaffMember::class, 'sender_id');
    }

    public function recipient()
    {
        return $this->belongsTo(StaffMember::class, 'recipient_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? \Storage::disk('public')->url($this->file_path) : null;
    }

    public function scopeBetween($query, $memberAId, $memberBId)
    {
        return $query->where(function ($q) use ($memberAId, $memberBId) {
            $q->where('sender_id', $memberAId)->where('recipient_id', $memberBId);
        })->orWhere(function ($q) use ($memberAId, $memberBId) {
            $q->where('sender_id', $memberBId)->where('recipient_id', $memberAId);
        });
    }
}
