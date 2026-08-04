<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffTeamMessage extends Model
{
    protected $fillable = [
        'sender_id',
        'message_text',
        'file_path',
    ];

    public function sender()
    {
        return $this->belongsTo(StaffMember::class, 'sender_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? \Storage::disk('public')->url($this->file_path) : null;
    }
}
