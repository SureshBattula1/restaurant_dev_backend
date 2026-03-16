<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\InventoryService;
use App\Jobs\SendLowStockAlert;

class LowStockAlert extends Command
{
    protected $signature = 'inventory:low-stock-alert';
    protected $description = 'Send alerts for low stock items';

    public function handle(InventoryService $inventoryService)
    {
        $locations = \App\Models\Location::where('status', 'active')->get();

        foreach ($locations as $location) {
            $lowStockItems = $inventoryService->getLowStockItems($location->id);

            foreach ($lowStockItems as $item) {
                SendLowStockAlert::dispatch($item, $location->id);
            }

            $this->info("Checked {$lowStockItems->count()} low stock items for location: {$location->name}");
        }
    }
}




