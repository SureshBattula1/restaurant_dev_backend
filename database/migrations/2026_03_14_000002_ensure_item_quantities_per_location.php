<?php

use App\Models\Item;
use App\Models\ItemQuantity;
use App\Models\Location;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $locations = Location::where('status', 'active')->pluck('id');
        $items = Item::where('track_quantity', true)
            ->where('status', 'active')
            ->get();

        foreach ($locations as $locationId) {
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

    public function down(): void
    {
        // No rollback - we don't delete existing item_quantity rows
    }
};
