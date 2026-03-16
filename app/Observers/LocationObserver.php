<?php

namespace App\Observers;

use App\Models\Location;
use App\Services\ItemQuantitySyncService;

class LocationObserver
{
    public function __construct(
        private ItemQuantitySyncService $syncService
    ) {}

    /**
     * When a new location (branch) is created, ensure item_quantity rows exist
     * for all track_quantity items at this location.
     */
    public function created(Location $location): void
    {
        $this->syncService->ensureAllItemQuantitiesForLocation($location->id);
    }
}
