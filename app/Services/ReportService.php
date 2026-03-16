<?php

namespace App\Services;

use App\Models\ReportsCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getDailySalesReport($locationId, $date)
    {
        $cacheKey = "sales_report_daily_{$locationId}_{$date}";
        
        return Cache::remember($cacheKey, 3600, function () use ($locationId, $date) {
            $sales = \App\Models\Sale::where('location_id', $locationId)
                ->whereDate('sale_date', $date)
                ->where('status', 'completed')
                ->get();

            return [
                'date' => $date,
                'total_sales' => $sales->count(),
                'total_revenue' => $sales->sum('total'),
                'total_tax' => $sales->sum('tax_amount'),
                'total_discount' => $sales->sum('discount_amount'),
                'sales' => $sales,
            ];
        });
    }

    public function getItemSalesReport($locationId, $startDate, $endDate)
    {
        return DB::table('sales_items')
            ->join('sales', 'sales_items.sale_id', '=', 'sales.id')
            ->join('items', 'sales_items.item_id', '=', 'items.id')
            ->where('sales.location_id', $locationId)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->select(
                'items.id',
                'items.name',
                'items.sku',
                DB::raw('SUM(sales_items.quantity) as total_quantity'),
                DB::raw('SUM(sales_items.total) as total_revenue'),
                DB::raw('COUNT(DISTINCT sales_items.sale_id) as times_sold')
            )
            ->groupBy('items.id', 'items.name', 'items.sku')
            ->orderBy('total_revenue', 'desc')
            ->get();
    }

    public function getInventoryValuation($locationId)
    {
        $items = \App\Models\ItemQuantity::with('item')
            ->where('location_id', $locationId)
            ->whereNull('stock_location_id')
            ->get()
            ->map(function ($itemQty) {
                $unitCost = $itemQty->cost_price > 0 ? $itemQty->cost_price : ($itemQty->item->cost_price ?? 0);
                return [
                    'item_id' => $itemQty->item_id,
                    'item_name' => $itemQty->item->name,
                    'sku' => $itemQty->item->sku,
                    'quantity' => $itemQty->quantity,
                    'unit_cost' => $unitCost,
                    'total_value' => $itemQty->quantity * $unitCost,
                ];
            });

        return [
            'location_id' => $locationId,
            'total_items' => $items->count(),
            'total_value' => $items->sum('total_value'),
            'items' => $items,
        ];
    }

    public function getProfitLossReport($locationId, $startDate, $endDate)
    {
        // Revenue
        $revenue = \App\Models\Sale::where('location_id', $locationId)
            ->where('status', 'completed')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->sum('total');

        // COGS
        $cogs = DB::table('sales_items')
            ->join('sales', 'sales_items.sale_id', '=', 'sales.id')
            ->join('items', 'sales_items.item_id', '=', 'items.id')
            ->where('sales.location_id', $locationId)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->select(DB::raw('SUM(sales_items.quantity * items.cost_price) as total'))
            ->value('total') ?? 0;

        // Expenses
        $expenses = \App\Models\Expense::where('location_id', $locationId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        $grossProfit = $revenue - $cogs;
        $netProfit = $grossProfit - $expenses;

        return [
            'period' => ['from' => $startDate, 'to' => $endDate],
            'revenue' => $revenue,
            'cost_of_goods_sold' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'net_profit' => $netProfit,
            'profit_margin' => $revenue > 0 ? ($netProfit / $revenue) * 100 : 0,
        ];
    }

    public function cacheReport($type, $locationId, $dateFrom, $dateTo, $data)
    {
        ReportsCache::create([
            'report_type' => $type,
            'location_id' => $locationId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'data' => $data,
            'generated_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);
    }
}




