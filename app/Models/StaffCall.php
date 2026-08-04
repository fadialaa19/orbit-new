<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffCall extends Model
{
    protected $fillable = ['scope', 'meet_code', 'started_by', 'started_at'];

    protected $casts = [
        'started_at' => 'datetime',
    ];

    public function starter(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'started_by');
    }

    // مكالمة تعتبر منتهية تلقائياً بعد 3 ساعات لو ما حدا أنهاها يدوياً،
    // تحسباً لموظف نسي يضغط "إنهاء المكالمة".
    public function isActive(): bool
    {
        return $this->started_at !== null && $this->started_at->gt(now()->subHours(3));
    }
}
