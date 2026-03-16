<?php

namespace App\Repositories\Eloquent;

use App\Models\ItemQuantity;
use App\Models\InventoryTransaction;
use App\Repositories\Contracts\InventoryRepositoryInterface;

class InventoryRepository extends BaseRepository implements InventoryRepositoryInterface
{
    public function __construct(\App\Models\Item $model)
    {
        parent::__construct($model);
    }

    public function updateStock($itemId, $locationId, $quantity, $type = 'out', $unitCost = 0)
    {
        // Ensure item_quantity record exists for this branch - create if missing (auto-create new record)
        $itemQuantity = $this->ensureItemQuantityExists($itemId, $locationId, $unitCost);

        if ($type === 'in') {
            $oldQty = (float) $itemQuantity->quantity;
            $oldCost = (float) ($itemQuantity->cost_price ?? 0);
            $itemQuantity->quantity += $quantity;
            if ($quantity > 0 && $unitCost > 0 && ($oldQty + $quantity) > 0) {
                $itemQuantity->cost_price = ($oldQty * $oldCost + $quantity * (float) $unitCost) / ($oldQty + $quantity);
            }
        } else {
            if ($itemQuantity->quantity < $quantity) {
                throw new \Exception("Insufficient stock. Available: {$itemQuantity->quantity}, Required: {$quantity}");
            }
            $itemQuantity->quantity -= $quantity;
        }

        $itemQuantity->save();
        return $itemQuantity;
    }

    /**
     * Ensure item_quantity record exists for item + location. Create with 0 quantity if missing.
     * Fixes: goods/stock not updating when no item_quantity exists for the branch.
     */
    protected function ensureItemQuantityExists(int $itemId, int $locationId, float $unitCost = 0): ItemQuantity
    {
        $item = \App\Models\Item::find($itemId);
        $costPrice = $unitCost > 0 ? $unitCost : ($item?->cost_price ?? 0);

        try {
            return ItemQuantity::firstOrCreate(
                [
                    'item_id' => $itemId,
                    'location_id' => $locationId,
                    'stock_location_id' => null,
                ],
                [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                    'cost_price' => $costPrice,
                ]
            );
        } catch (\Illuminate\Database\QueryException $e) {
            // Race condition: duplicate key - another request created it - fetch existing
            $isDuplicate = str_contains($e->getMessage(), 'Duplicate') || in_array($e->getCode(), ['23000', 23000, 1062]);
            if ($isDuplicate) {
                $existing = ItemQuantity::where('item_id', $itemId)
                    ->where('location_id', $locationId)
                    ->whereNull('stock_location_id')
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }
            throw $e;
        }
    }

    public function getStockQuantity($itemId, $locationId)
    {
        $itemQuantity = ItemQuantity::where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->whereNull('stock_location_id')
            ->first();

        return $itemQuantity ? $itemQuantity->quantity : 0;
    }

    public function getLowStockItems($locationId)
    {
        $query = $this->model->with(['quantities' => function ($query) use ($locationId) {
            $query->whereNull('stock_location_id');
            if ($locationId) {
                $query->where('location_id', $locationId);
            }
        }])
        ->where('track_quantity', true)
        ->where('status', 'active');

        return $query->get()->filter(function ($item) use ($locationId) {
            // If locationId is null (super admin viewing all), sum all locations
            if ($locationId) {
                $quantity = $item->quantities
                    ->where('location_id', $locationId)
                    ->sum('quantity') ?? 0;
            } else {
                // Sum quantities across all locations
                $quantity = $item->quantities->sum('quantity') ?? 0;
            }
            return $quantity <= $item->low_stock_threshold;
        });
    }

    public function createTransaction(array $data)
    {
        return InventoryTransaction::create($data);
    }
}

