<?php

namespace App\Listeners;

use App\Events\KitchenOrderCreated;
use App\Events\KitchenOrderStatusChanged;

class UpdateKitchenDisplay
{
    public function handle(KitchenOrderCreated|KitchenOrderStatusChanged $event): void
    {
        // Kitchen display is updated via WebSocket broadcasting
        // This listener can be used for additional processing if needed
    }
}




