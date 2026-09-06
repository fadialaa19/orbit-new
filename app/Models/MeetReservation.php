<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetReservation extends Model
{
    protected $fillable = [
        'meet_id',
        'user_id',
        'attended',
        'attended_full',
        'xp_awarded',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
            'attended_full' => 'boolean',
            'xp_awarded' => 'boolean',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function meet(): BelongsTo
    {
        return $this->belongsTo(Meet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
