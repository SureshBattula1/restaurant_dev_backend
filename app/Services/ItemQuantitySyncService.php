<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemQuantity;
use App\Models\Location;

class ItemQuantitySyncService
{
    /**
     * Ensure item_quantity rows exist for an item across all active locations (branches).
     * Uses stock_location_id = null for main branch-level stock.
     */
    public function ensureItemQuantitiesForAllLocations(Item $item): void
    {
        if (!$item->track_quantity) {
            return;
        }

        $locations = Location::where('status', 'active')->get();

        foreach ($locations as $location) {
            ItemQuantity::firstOrCreate(
                [
                    'item_id' => $item->id,
                    'location_id' => $location->id,
                    'stock_location_id' => null,
                ],
                [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                    'cost_price' => $item->cost_price ?? 0,
                ]
            );
        }
    }

    /**
     * Ensure item_quantity rows exist for a location across all track_quantity items.
     */
    public function ensureAllItemQuantitiesForLocation(int $locationId): void
    {
        $items = Item::where('track_quantity', true)
            ->where('status', 'active')
            ->get();

        foreach ($items as $item) {
            ItemQuantity::firstOrCreate(
                [
                    'item_id' => $item->id,
                    'location_id' => $locationId,
                    'stock_location_id' => null,
                ],
                [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                    'cost_price' => $item->cost_price ?? 0,
                ]
            );
        }
    }
}
