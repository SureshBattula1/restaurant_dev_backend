<?php

namespace App\Services;

use App\Models\PurchaseOrder;

class PurchaseOrderConfirmationService
{

    /**
     * Confirm purchase order. Stock is NOT added here - only Receiving adds stock.
     * This prevents double-add when both Confirm and Receive are used.
     */
    public function confirm(PurchaseOrder $order): void
    {
        if (!$order->location_id) {
            throw new \InvalidArgumentException('Purchase order must have a location.');
        }

        $order->load('items.item');
        // Stock is added only when goods are received (ReceivingController)
    }

    /**
     * Revert purchase order confirmation. No stock removal - stock is only added at Receiving.
     */
    public function revert(PurchaseOrder $order): void
    {
        $order->load('items.item');
        // Stock is managed only at Receiving; nothing to revert
    }
}
