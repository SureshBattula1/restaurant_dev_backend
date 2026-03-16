<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\Receiving;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function createPurchaseOrder(array $data)
    {
        return DB::transaction(function () use ($data) {
            $poNumber = 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

            $purchaseOrder = PurchaseOrder::create([
                'supplier_id' => $data['supplier_id'],
                'location_id' => $data['location_id'],
                'po_number' => $poNumber,
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'status' => 'pending',
                'created_by' => auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = 0;
            $tax = 0;

            foreach ($data['items'] as $itemData) {
                $itemSubtotal = $itemData['quantity'] * $itemData['unit_cost'];
                $itemTax = ($itemSubtotal * ($itemData['tax_rate'] ?? 0)) / 100;
                $itemTotal = $itemSubtotal + $itemTax;

                $subtotal += $itemSubtotal;
                $tax += $itemTax;

                $purchaseOrder->items()->create([
                    'item_id' => $itemData['item_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'tax_rate' => $itemData['tax_rate'] ?? 0,
                    'subtotal' => $itemSubtotal,
                    'tax' => $itemTax,
                    'total' => $itemTotal,
                ]);
            }

            $purchaseOrder->update([
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
            ]);

            return $purchaseOrder->load('items.item', 'supplier');
        });
    }

    public function receiveGoods(array $data, InventoryService $inventoryService)
    {
        return DB::transaction(function () use ($data, $inventoryService) {
            $purchaseOrder = PurchaseOrder::findOrFail($data['purchase_order_id']);
            $receivingNumber = 'REC-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

            $receiving = Receiving::create([
                'purchase_order_id' => $data['purchase_order_id'],
                'location_id' => $data['location_id'],
                'receiving_number' => $receivingNumber,
                'receiving_date' => $data['receiving_date'],
                'status' => 'pending',
                'received_by' => auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $itemData) {
                $purchaseItem = \App\Models\PurchaseItem::findOrFail($itemData['purchase_item_id']);

                $receiving->items()->create([
                    'purchase_item_id' => $itemData['purchase_item_id'],
                    'item_id' => $purchaseItem->item_id,
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'expiry_date' => $itemData['expiry_date'] ?? null,
                ]);

                // Update inventory
                $inventoryService->updateStock(
                    $purchaseItem->item_id,
                    $data['location_id'],
                    $itemData['quantity'],
                    'in',
                    $itemData['unit_cost']
                );

                $purchaseItem->increment('received_quantity', $itemData['quantity']);
            }

            // Update purchase order status
            $totalReceived = $purchaseOrder->items->sum('received_quantity');
            $totalOrdered = $purchaseOrder->items->sum('quantity');

            if ($totalReceived >= $totalOrdered) {
                $purchaseOrder->update(['status' => 'received']);
            } elseif ($totalReceived > 0) {
                $purchaseOrder->update(['status' => 'partial']);
            }

            $receiving->update(['status' => 'completed']);

            return $receiving->load('items.item');
        });
    }
}




