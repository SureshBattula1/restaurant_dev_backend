<?php

namespace App\Events;

use App\Models\KitchenOrder;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KitchenOrderStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public KitchenOrder $order)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('kitchen-orders.' . $this->order->location_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.status.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'order' => $this->order->load('items.item', 'sale'),
        ];
    }
}




