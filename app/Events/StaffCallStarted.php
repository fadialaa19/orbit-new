<?php

namespace App\Events;

use App\Models\StaffCall;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StaffCallStarted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $scope;
    public StaffCall $call;
    public array $channels;

    public function __construct(string $scope, StaffCall $call, array $channels)
    {
        $this->scope = $scope;
        $this->call = $call;
        $this->channels = $channels;
    }

    public function broadcastOn(): array
    {
        return $this->channels;
    }

    public function broadcastAs()
    {
        return 'StaffCallStarted';
    }

    public function broadcastWith()
    {
        return [
            'scope' => $this->scope,
            'meet_url' => 'https://meet.google.com/' . $this->call->meet_code,
            'started_by' => $this->call->starter?->name,
        ];
    }
}
