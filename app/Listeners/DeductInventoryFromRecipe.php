<?php

namespace App\Listeners;

use App\Events\KitchenOrderCreated;
use App\Services\InventoryService;

class DeductInventoryFromRecipe
{
    public function __construct(private InventoryService $inventoryService)
    {
        //
    }

    public function handle(KitchenOrderCreated $event): void
    {
        $order = $event->order;

        foreach ($order->items as $item) {
            $saleItem = $item->saleItem;
            $itemModel = $saleItem->item;

            if ($itemModel->recipe) {
                $this->inventoryService->deductFromRecipe(
                    $itemModel->recipe->id,
                    $saleItem->quantity,
                    $order->location_id
                );
            }
        }
    }
}




