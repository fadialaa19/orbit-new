<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StaffMeeting extends Model
{
    protected $fillable = ['title', 'description', 'scheduled_at', 'meet_code', 'created_by', 'cancelled_at'];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'created_by');
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(StaffMember::class, 'staff_meeting_attendees');
    }

    public function getMeetUrlAttribute(): string
    {
        return 'https://meet.google.com/' . $this->meet_code;
    }

    public function getIsCancelledAttribute(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function scopeVisibleTo($query, int $staffMemberId)
    {
        return $query->where(function ($q) use ($staffMemberId) {
            $q->where('created_by', $staffMemberId)
                ->orWhereHas('attendees', fn ($a) => $a->where('staff_members.id', $staffMemberId));
        });
    }
}
