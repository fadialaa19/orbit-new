<?php

namespace App\Events;

use App\Models\StaffTeamMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffTeamMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct(StaffTeamMessage $message)
    {
        $this->message = $message->loadMissing('sender:id,name,avatar');
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('staff.team-chat'),
        ];
    }

    public function broadcastAs()
    {
        return 'StaffTeamMessageSent';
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
