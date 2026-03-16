<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Exports\PurchaseOrderExport;
use App\Models\PurchaseOrder;
use Dompdf\Dompdf;
use Maatwebsite\Excel\Facades\Excel;

class PurchaseOrderExportController extends Controller
{
    public function excel($id)
    {
        $order = PurchaseOrder::with(['items.item'])->findOrFail($id);
        $this->authorizeOrder($order);

        $filename = 'purchase-order-' . $order->po_number . '.xlsx';

        return Excel::download(new PurchaseOrderExport($order), $filename);
    }

    public function pdf($id)
    {
        $order = PurchaseOrder::with(['items.item', 'supplier.person'])->findOrFail($id);
        $this->authorizeOrder($order);

        $items = $order->items->map(function ($item) {
            $price = $item->price ?? $item->unit_cost ?? 0;
            $qty = $item->supplier_qty ?? $item->required_qty ?? $item->quantity ?? 0;
            return [
                'item_name' => $item->item?->name ?? '',
                'item_code' => $item->item?->sku ?? '',
                'required_qty' => $item->required_qty ?? $item->quantity,
                'supplier_qty' => $item->supplier_qty ?? 0,
                'received_qty' => $item->received_quantity ?? 0,
                'price' => $price,
                'total' => round((float) $qty * (float) $price, 2),
            ];
        });

        $html = view('purchase-order-export', [
            'order' => $order,
            'items' => $items,
        ])->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response()->streamDownload(
            fn () => print($dompdf->output()),
            'purchase-order-' . $order->po_number . '.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    protected function authorizeOrder(PurchaseOrder $order): void
    {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return;
        }
        if ($user->location_id != $order->location_id) {
            abort(403, 'You do not have access to this order');
        }
    }
}
