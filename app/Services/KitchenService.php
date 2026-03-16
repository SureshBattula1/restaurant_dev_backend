<?php

namespace App\Services;

use App\Models\KitchenOrder;
use App\Events\KitchenOrderStatusChanged;

class KitchenService
{
    public function updateOrderStatus($orderId, $status, $estimatedTime = null)
    {
        $order = KitchenOrder::findOrFail($orderId);

        $updateData = ['status' => $status];

        if ($estimatedTime !== null) {
            $updateData['estimated_time'] = $estimatedTime;
        }

        if ($status === 'preparing' && !$order->started_at) {
            $updateData['started_at'] = now();
        }

        if (in_array($status, ['ready', 'delivered', 'cancelled'])) {
            $updateData['completed_at'] = now();
        }

        $order->update($updateData);

        // Broadcast status change
        event(new KitchenOrderStatusChanged($order));

        // OPTIMIZATION: Load only needed fields
        return $order->load([
            'items:id,kitchen_order_id,sale_item_id,menu_item_id,quantity,status,notes',
            'items.item:id,name,sku'
        ]);
    }

    public function updateItemStatus($itemId, $status)
    {
        $item = \App\Models\KitchenOrderItem::findOrFail($itemId);
        $item->update(['status' => $status]);

        $order = $item->kitchenOrder;

        // Check if all items are ready
        $allReady = $order->items()->where('status', '!=', 'ready')->count() === 0;
        if ($allReady && $order->status !== 'ready') {
            $this->updateOrderStatus($order->id, 'ready');
        }

        event(new KitchenOrderStatusChanged($order->fresh()));

        return $item;
    }

    public function getActiveOrders($locationId)
    {
        // OPTIMIZATION: Load only needed fields
        $query = KitchenOrder::with([
            'items:id,kitchen_order_id,sale_item_id,menu_item_id,quantity,status,notes',
            'items.item:id,name,sku',
            'sale:id,sale_number,sale_date,table_number,total,status'
        ])
        ->select('id', 'sale_id', 'location_id', 'status', 'priority', 'estimated_time', 
                 'started_at', 'completed_at', 'created_at', 'updated_at')
        ->whereIn('status', ['pending', 'preparing', 'cooking'])
        ->orderBy('priority', 'desc')
        ->orderBy('created_at', 'asc');
        
        // If locationId is null (superadmin viewing all), don't filter by location
        // Otherwise filter by location
        if ($locationId !== null) {
            $query->where('location_id', $locationId);
        }
        
        return $query->get();
    }
}

