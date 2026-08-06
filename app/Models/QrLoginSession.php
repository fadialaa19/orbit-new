<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrLoginSession extends Model
{
    protected $fillable = ['token', 'user_id', 'status', 'auth_token', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
