<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InventoryReportController extends Controller
{
    use LocationFilterTrait;

    public function valuation(Request $request)
    {
        $locationId = $this->getLocationId($request);

        $query = \App\Models\ItemQuantity::with('item')->whereNull('stock_location_id');

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $items = $query->get()
            ->map(function ($itemQty) {
                if (!$itemQty->item) {
                    return null;
                }
                $unitCost = $itemQty->cost_price > 0 ? $itemQty->cost_price : ($itemQty->item->cost_price ?? 0);
                return [
                    'item_id' => $itemQty->item_id,
                    'item_name' => $itemQty->item->name,
                    'sku' => $itemQty->item->sku,
                    'location_id' => $itemQty->location_id,
                    'quantity' => $itemQty->quantity,
                    'unit_cost' => $unitCost,
                    'total_value' => $itemQty->quantity * $unitCost,
                ];
            })
            ->filter(); // Remove null entries

        $totalValue = $items->sum('total_value');

        return response()->json([
            'location_id' => $locationId,
            'total_items' => $items->count(),
            'total_value' => $totalValue,
            'items' => $items,
        ]);
    }

    public function lowStock(Request $request)
    {
        $locationId = $this->getLocationId($request);

        $query = \App\Models\Item::where('track_quantity', true)
            ->where('status', 'active');
        
        if ($locationId) {
            $query->whereHas('quantities', function ($q) use ($locationId) {
                $q->whereNull('stock_location_id')
                    ->where('location_id', $locationId)
                    ->whereColumn('quantity', '<=', 'items.low_stock_threshold');
            })
            ->with(['quantities' => function ($q) use ($locationId) {
                $q->whereNull('stock_location_id')->where('location_id', $locationId);
            }]);
        } else {
            $query->whereHas('quantities', function ($q) {
                $q->whereNull('stock_location_id')
                    ->whereColumn('quantity', '<=', 'items.low_stock_threshold');
            })
            ->with(['quantities' => function ($q) {
                $q->whereNull('stock_location_id');
            }]);
        }

        $items = $query->get();

        return response()->json([
            'location_id' => $locationId,
            'items' => $items,
        ]);
    }

    public function stockMovement(Request $request)
    {
        $locationId = $this->getLocationId($request);
        $dateFromInput = $request->get('date_from');
        $dateToInput = $request->get('date_to');
        if ($dateFromInput && $dateToInput) {
            $startDate = Carbon::parse($dateFromInput)->startOfDay();
            $endDate = Carbon::parse($dateToInput)->endOfDay();
        } else {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        $query = \App\Models\InventoryTransaction::with('item')
            ->whereBetween('created_at', [$startDate, $endDate]);
        
        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $transactions = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'period' => [
                'from' => $startDate,
                'to' => $endDate,
            ],
            'location_id' => $locationId,
            'transactions' => $transactions,
        ]);
    }
}

