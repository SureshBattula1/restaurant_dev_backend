<?php

namespace App\Services;

use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Jobs\UpdateInventory;
use App\Events\LowStockAlert;

class InventoryService
{
    public function __construct(
        private InventoryRepositoryInterface $inventoryRepository
    ) {}

    public function updateStock($itemId, $locationId, $quantity, $type = 'out', $unitCost = 0, $referenceType = null, $referenceId = null, $notes = null)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($itemId, $locationId, $quantity, $type, $unitCost, $referenceType, $referenceId, $notes) {
            // Validate stock availability before deducting
            if ($type === 'out') {
                $currentStock = $this->inventoryRepository->getStockQuantity($itemId, $locationId);
                if ($currentStock < $quantity) {
                    throw new \Exception(
                        "Insufficient stock. Available: {$currentStock}, Required: {$quantity}"
                    );
                }
            }
            
            $itemQuantity = $this->inventoryRepository->updateStock($itemId, $locationId, $quantity, $type, $unitCost);

            // Create transaction record
            $transactionData = [
                'item_id' => $itemId,
                'location_id' => $locationId,
                'transaction_type' => $type,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'user_id' => auth()->id(),
            ];
            if ($referenceType !== null) {
                $transactionData['reference_type'] = $referenceType;
            }
            if ($referenceId !== null) {
                $transactionData['reference_id'] = $referenceId;
            }
            if ($notes !== null) {
                $transactionData['notes'] = $notes;
            }
            $this->inventoryRepository->createTransaction($transactionData);

            // Check for low stock
            $item = \App\Models\Item::find($itemId);
            if ($item && $item->track_quantity && $itemQuantity->quantity <= $item->low_stock_threshold) {
                event(new LowStockAlert($item, $locationId, $itemQuantity->quantity, $item->low_stock_threshold));
            }

            // Process asynchronously for high concurrency
            UpdateInventory::dispatch($itemId, $locationId);

            return $itemQuantity;
        });
    }

    public function deductFromRecipe($recipeId, $quantity, $locationId)
    {
        $recipe = \App\Models\Recipe::with('ingredients.ingredient')->findOrFail($recipeId);
        
        foreach ($recipe->ingredients as $ingredient) {
            $requiredQuantity = ($ingredient->quantity / $recipe->yield_quantity) * $quantity;
            $this->updateStock(
                $ingredient->ingredient_item_id,
                $locationId,
                $requiredQuantity,
                'out',
                $ingredient->ingredient->cost_price ?? 0
            );
        }
    }

    public function getLowStockItems($locationId)
    {
        return $this->inventoryRepository->getLowStockItems($locationId);
    }

    public function getStockQuantity($itemId, $locationId)
    {
        return $this->inventoryRepository->getStockQuantity($itemId, $locationId);
    }

    /**
     * Revert an inventory transaction (reverse stock and mark as reverted).
     * Used by StockController and PurchaseOrderController for item-wise revert.
     */
    public function revertTransaction(\App\Models\InventoryTransaction $transaction): void
    {
        if ($transaction->reverted_at) {
            throw new \Exception('Transaction has already been reverted');
        }

        $reverseType = $transaction->transaction_type === 'in' ? 'out' : 'in';

        if ($reverseType === 'out') {
            $currentStock = $this->getStockQuantity($transaction->item_id, $transaction->location_id);
            if ($currentStock < $transaction->quantity) {
                throw new \Exception("Insufficient stock to revert. Available: {$currentStock}");
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($transaction, $reverseType) {
            $this->inventoryRepository->updateStock(
                $transaction->item_id,
                $transaction->location_id,
                $transaction->quantity,
                $reverseType
            );

            $transaction->update([
                'reverted_at' => now(),
                'reverted_by' => auth()->id(),
            ]);

            \App\Models\InventoryTransaction::create([
                'item_id' => $transaction->item_id,
                'location_id' => $transaction->location_id,
                'transaction_type' => $reverseType,
                'quantity' => $transaction->quantity,
                'unit_cost' => $transaction->unit_cost,
                'reference_type' => 'reversal',
                'reference_id' => $transaction->id,
                'notes' => 'Reverted transaction #' . $transaction->id,
                'user_id' => auth()->id(),
            ]);
        });
    }
}

