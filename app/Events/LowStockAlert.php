<?php

namespace App\Events;

use App\Models\Item;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LowStockAlert implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Item $item, public int $locationId, public float $currentQuantity, public float $threshold)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('location.' . $this->locationId),
            new Channel('admin'), // For superadmin
        ];
    }

    public function broadcastAs(): string
    {
        return 'low-stock-alert';
    }

    public function broadcastWith(): array
    {
        return [
            'item_id' => $this->item->id,
            'item_name' => $this->item->name,
            'item_sku' => $this->item->sku,
            'location_id' => $this->locationId,
            'current_quantity' => $this->currentQuantity,
            'threshold' => $this->threshold,
            'unit' => $this->item->unit,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}

