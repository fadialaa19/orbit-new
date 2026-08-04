<?php

namespace App\Events;

use App\Models\StaffDirectMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffDirectMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct(StaffDirectMessage $message)
    {
        $this->message = $message;
    }

    public function broadcastOn(): array
    {
        // نبعتها على قناة المستلم الخاصة فقط - هو الوحيد اللي المفروض يعرف
        // إنه في رسالة جديدة وصلته لحظياً
        return [
            new PrivateChannel('staff.member.' . $this->message->recipient_id),
        ];
    }

    public function broadcastAs()
    {
        return 'StaffDirectMessageSent';
    }

    public function broadcastWith()
    {
        return [
            'message' => [
                'id' => $this->message->id,
                'sender_id' => $this->message->sender_id,
                'recipient_id' => $this->message->recipient_id,
                'message_text' => $this->message->message_text,
                'file_url' => $this->message->file_url,
                'is_urgent' => $this->message->is_urgent,
                'created_at' => $this->message->created_at->toISOString(),
            ],
        ];
    }
}
