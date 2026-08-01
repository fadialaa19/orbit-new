<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subject',
        'priority',
        'status',
        'ai_summary',
        'chat_history',
        'last_reply_at',
        'admin_last_viewed_at',
    ];

    protected $casts = [
        'chat_history' => 'array',
        'last_reply_at' => 'datetime',
        'admin_last_viewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->morphMany(Message::class, 'messageable');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', ['high', 'urgent']);
    }

    /**
     * تذكرة تُعتبر "غير مقروءة" من الأدمن لو فيها رسالة من الطالب (sender_type
     * = user) بعد آخر مرة فتح فيها أي أدمن محادثتها (أو ما فتحها أبداً).
     */
    public function scopeWithUnreadForAdmin($query)
    {
        return $query->withExists(['messages as has_unread_for_admin' => function ($q) {
            $q->where('sender_type', 'user')
                ->where(function ($q2) {
                    $q2->whereColumn('chat_messages.created_at', '>', 'support_tickets.admin_last_viewed_at')
                        ->orWhereNull('support_tickets.admin_last_viewed_at');
                });
        }]);
    }
}

