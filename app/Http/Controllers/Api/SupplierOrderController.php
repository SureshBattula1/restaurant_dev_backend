<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;

class SupplierOrderController extends Controller
{
    public function show(string $token)
    {
        $order = PurchaseOrder::where('secure_token', $token)
            ->with(['items.item:id,name,sku,unit', 'supplier.person'])
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($order->token_expires_at && $order->token_expires_at->isPast()) {
            return response()->json(['message' => 'This order link has expired'], 410);
        }

        if (!in_array($order->status, [
            PurchaseOrder::STATUS_SENT_TO_SUPPLIER,
            PurchaseOrder::STATUS_SUPPLIER_SUBMITTED,
        ])) {
            return response()->json(['message' => 'Order is not available for supplier input'], 403);
        }

        $items = $order->items->map(function ($item) {
            return [
                'id' => $item->id,
                'item_name' => $item->item?->name,
                'item_code' => $item->item?->sku,
                'unit' => $item->item?->unit,
                'required_qty' => (float) ($item->required_qty ?? $item->quantity),
                'supplier_qty' => $item->supplier_qty ? (float) $item->supplier_qty : null,
                'price' => $item->price ? (float) $item->price : null,
            ];
        });

        return response()->json([
            'order_number' => $order->po_number,
            'order_date' => $order->order_date?->format('Y-m-d'),
            'status' => $order->status,
            'items' => $items,
        ]);
    }

    public function submit(Request $request, string $token)
    {
        $order = PurchaseOrder::where('secure_token', $token)->with('items')->first();

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($order->token_expires_at && $order->token_expires_at->isPast()) {
            return response()->json(['message' => 'This order link has expired'], 410);
        }

        if ($order->status !== PurchaseOrder::STATUS_SENT_TO_SUPPLIER) {
            return response()->json(['message' => 'Order cannot be modified'], 403);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:purchase_items,id',
            'items.*.supplier_qty' => 'required|numeric|min:0',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        $itemIds = $order->items->pluck('id')->toArray();
        foreach ($validated['items'] as $row) {
            if (!in_array($row['id'], $itemIds)) {
                return response()->json(['message' => 'Invalid item for this order'], 422);
            }
        }

        $subtotal = 0;
        foreach ($validated['items'] as $row) {
            $supplierQty = (float) $row['supplier_qty'];
            $price = (float) $row['price'];
            $total = $supplierQty * $price;
            $subtotal += $total;

            $order->items()->where('id', $row['id'])->update([
                'supplier_qty' => $supplierQty,
                'price' => $price,
                'subtotal' => $total,
                'tax' => 0,
                'total' => $total,
            ]);
        }

        $order->update([
            'status' => PurchaseOrder::STATUS_SUPPLIER_SUBMITTED,
            'subtotal' => $subtotal,
            'tax' => 0,
            'total' => $subtotal,
            'token_expires_at' => now(),
        ]);

        return response()->json([
            'message' => 'Order submitted successfully',
            'order_number' => $order->po_number,
        ]);
    }
}
