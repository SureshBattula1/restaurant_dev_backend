<?php

namespace App\Events;

use App\Models\PurchaseOrder;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PurchaseOrderCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public PurchaseOrder $purchaseOrder)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('location.' . $this->purchaseOrder->location_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'PurchaseOrderCreated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->purchaseOrder->id,
            'po_number' => $this->purchaseOrder->po_number,
            'status' => $this->purchaseOrder->status,
            'location_id' => $this->purchaseOrder->location_id,
            'total' => $this->purchaseOrder->total,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}




