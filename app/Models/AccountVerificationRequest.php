<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountVerificationRequest extends Model
{
    protected $fillable = ['user_id', 'status', 'review_note', 'reviewed_by', 'reviewed_at'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
