<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MenuCardUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $locationId)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('menu-card.' . $this->locationId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MenuCardUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'location_id' => $this->locationId,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
