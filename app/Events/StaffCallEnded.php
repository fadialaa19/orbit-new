<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffCallEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $scope;
    public array $channels;

    public function __construct(string $scope, array $channels)
    {
        $this->scope = $scope;
        $this->channels = $channels;
    }

    public function broadcastOn(): array
    {
        return $this->channels;
    }

    public function broadcastAs()
    {
        return 'StaffCallEnded';
    }

    public function broadcastWith()
    {
        return ['scope' => $this->scope];
    }
}
