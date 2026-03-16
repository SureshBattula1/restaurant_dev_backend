<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RawMaterialsDashboardController extends Controller
{
    use LocationFilterTrait;

    public function __construct(private InventoryService $inventoryService)
    {
        //
    }

    public function dashboard(Request $request)
    {
        $locationId = $this->getLocationId($request);

        // Get all raw materials with stock levels
        $query = \App\Models\Item::with(['category', 'quantities' => function ($q) use ($locationId) {
            $q->whereNull('stock_location_id');
            if ($locationId) {
                $q->where('location_id', $locationId);
            }
        }])
        ->where('track_quantity', true)
        ->where('status', 'active');

        $items = $query->get()->map(function ($item) use ($locationId) {
            if ($locationId) {
                $locationQuantities = $item->quantities->where('location_id', $locationId)->whereNull('stock_location_id');
                $quantity = $locationQuantities->sum('quantity') ?? 0;
                $costPrice = $locationQuantities->first()?->cost_price > 0
                    ? $locationQuantities->first()->cost_price
                    : ($item->cost_price ?? 0);
            } else {
                $quantity = $item->quantities->sum('quantity') ?? 0;
                $costPrice = $item->cost_price ?? 0;
            }

            $stockValue = $quantity * $costPrice;
            
            // Determine stock status
            $status = 'good';
            if ($quantity <= 0) {
                $status = 'out-of-stock';
            } elseif ($quantity <= $item->low_stock_threshold) {
                $status = 'low';
            } elseif ($quantity <= ($item->low_stock_threshold * 2)) {
                $status = 'warning';
            }

            return [
                'id' => $item->id,
                'name' => $item->name,
                'sku' => $item->sku,
                'unit' => $item->unit,
                'cost_price' => $costPrice ?? $item->cost_price ?? 0,
                'current_quantity' => $quantity,
                'low_stock_threshold' => $item->low_stock_threshold,
                'stock_status' => $status,
                'stock_value' => $stockValue,
                'category' => $item->category,
            ];
        });

        // Get low stock items
        $lowStockItems = $items->filter(function ($item) {
            return $item['stock_status'] === 'low' || $item['stock_status'] === 'out-of-stock';
        })->values();

        // Calculate totals
        $totalItems = $items->count();
        $totalValue = $items->sum('stock_value');
        $lowStockCount = $lowStockItems->count();
        $outOfStockCount = $items->where('stock_status', 'out-of-stock')->count();

        // Get consumption trends (last 30 days)
        $startDate = now()->subDays(30);
        $consumptionQuery = DB::table('inventory_transactions')
            ->join('items', 'inventory_transactions.item_id', '=', 'items.id')
            ->where('inventory_transactions.transaction_type', 'out')
            ->where('inventory_transactions.created_at', '>=', $startDate);

        if ($locationId) {
            $consumptionQuery->where('inventory_transactions.location_id', $locationId);
        }

        $consumptionTrends = $consumptionQuery
            ->select(
                'items.id',
                'items.name',
                DB::raw('SUM(inventory_transactions.quantity) as total_consumed'),
                DB::raw('DATE(inventory_transactions.created_at) as date')
            )
            ->groupBy('items.id', 'items.name', DB::raw('DATE(inventory_transactions.created_at)'))
            ->orderBy('date', 'desc')
            ->get()
            ->groupBy('id')
            ->map(function ($group) {
                return [
                    'item_id' => $group->first()->id,
                    'item_name' => $group->first()->name,
                    'daily_consumption' => $group->map(function ($item) {
                        return [
                            'date' => $item->date,
                            'quantity' => $item->total_consumed,
                        ];
                    })->values(),
                ];
            })
            ->values();

        return response()->json([
            'location_id' => $locationId,
            'summary' => [
                'total_items' => $totalItems,
                'total_stock_value' => $totalValue,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
            ],
            'items' => $items,
            'low_stock_items' => $lowStockItems,
            'consumption_trends' => $consumptionTrends,
        ]);
    }

    public function getLowStockAlerts(Request $request)
    {
        $locationId = $this->getLocationId($request);
        $items = $this->inventoryService->getLowStockItems($locationId);

        // Enhance with additional details
        $alerts = $items->map(function ($item) use ($locationId) {
            if ($locationId) {
                $locationQuantities = $item->quantities->where('location_id', $locationId)->whereNull('stock_location_id');
                $quantity = $locationQuantities->sum('quantity') ?? 0;
                $costPrice = $locationQuantities->first()?->cost_price > 0
                    ? $locationQuantities->first()->cost_price
                    : ($item->cost_price ?? 0);
            } else {
                $quantity = $item->quantities->sum('quantity') ?? 0;
                $costPrice = $item->cost_price ?? 0;
            }

            return [
                'item_id' => $item->id,
                'item_name' => $item->name,
                'item_sku' => $item->sku,
                'unit' => $item->unit,
                'current_quantity' => $quantity,
                'threshold' => $item->low_stock_threshold,
                'shortage' => max(0, $item->low_stock_threshold - $quantity),
                'status' => $quantity <= 0 ? 'out-of-stock' : 'low',
                'cost_price' => $costPrice,
                'estimated_cost_to_restock' => max(0, $item->low_stock_threshold - $quantity) * $costPrice,
            ];
        });

        return response()->json($alerts);
    }
}
