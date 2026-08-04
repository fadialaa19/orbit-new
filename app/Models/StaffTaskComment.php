<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffTaskComment extends Model
{
    protected $fillable = [
        'staff_task_id',
        'sender_id',
        'message_text',
    ];

    public function sender()
    {
        return $this->belongsTo(StaffMember::class, 'sender_id');
    }

    public function task()
    {
        return $this->belongsTo(StaffTask::class, 'staff_task_id');
    }
}
