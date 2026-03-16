<?php

namespace App\Exports;

use App\Models\PurchaseOrder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PurchaseOrderExport implements FromCollection, WithHeadings
{
    public function __construct(
        public PurchaseOrder $order
    ) {}

    public function collection()
    {
        return $this->order->items->load('item')->map(function ($item) {
            $price = $item->price ?? $item->unit_cost ?? 0;
            $qty = $item->supplier_qty ?? $item->required_qty ?? $item->quantity ?? 0;
            $total = (float) $qty * (float) $price;

            return [
                $item->item?->name ?? '',
                $item->item?->sku ?? '',
                (float) ($item->required_qty ?? $item->quantity),
                (float) ($item->supplier_qty ?? 0),
                (float) ($item->received_quantity ?? 0),
                (float) $price,
                round($total, 2),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Item Name',
            'Item Code',
            'Required Qty',
            'Supplier Qty',
            'Received Qty',
            'Price',
            'Total',
        ];
    }
}
