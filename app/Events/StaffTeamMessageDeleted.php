<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffTeamMessageDeleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $messageId)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('staff.team-chat'),
        ];
    }

    public function broadcastAs()
    {
        return 'StaffTeamMessageDeleted';
    }

    public function broadcastWith()
    {
        return ['id' => $this->messageId];
    }
}
