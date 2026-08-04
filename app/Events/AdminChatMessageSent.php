<?php

namespace App\Events;

use App\Models\AdminChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AdminChatMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct(AdminChatMessage $message)
    {
        $this->message = $message->loadMissing('sender:id,name,avatar');
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('admin.team-chat'),
        ];
    }

    public function broadcastAs()
    {
        return 'AdminChatMessageSent';
    }

    public function broadcastWith()
    {
        return [
            'message' => [
                'id' => $this->message->id,
                'sender' => $this->message->sender,
                'message_text' => $this->message->message_text,
                'file_url' => $this->message->file_url,
                'created_at' => $this->message->created_at->toISOString(),
            ],
        ];
    }
}
