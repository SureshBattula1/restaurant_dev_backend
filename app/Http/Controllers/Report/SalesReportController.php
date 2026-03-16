<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller
{
    use LocationFilterTrait;

    public function daily(Request $request)
    {
        $locationId = $this->getLocationId($request);
        $date = $request->get('date', now()->toDateString());
        $cacheKey = $locationId ? "sales_report_daily_{$locationId}_{$date}" : "sales_report_daily_all_{$date}";
        
        return Cache::remember($cacheKey, 3600, function () use ($locationId, $date) {
            $query = \App\Models\Sale::whereDate('sale_date', $date)
                ->where('status', 'completed');
            
            if ($locationId) {
                $query->where('location_id', $locationId);
            }
            
            // OPTIMIZATION: Use aggregation instead of loading all sales
            $stats = $query->selectRaw('
                COUNT(*) as total_sales,
                COALESCE(SUM(total), 0) as total_revenue,
                COALESCE(SUM(tax_amount), 0) as total_tax,
                COALESCE(SUM(discount_amount), 0) as total_discount
            ')->first();

            return [
                'date' => $date,
                'location_id' => $locationId,
                'total_sales' => $stats->total_sales ?? 0,
                'total_revenue' => $stats->total_revenue ?? 0,
                'total_tax' => $stats->total_tax ?? 0,
                'total_discount' => $stats->total_discount ?? 0,
                // OPTIMIZATION: Don't return full sales array - too large
                // If needed, use separate endpoint with pagination
            ];
        });
    }

    public function itemWise(Request $request)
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

        $query = DB::table('sales_items')
            ->join('sales', 'sales_items.sale_id', '=', 'sales.id')
            ->join('menu_items', 'sales_items.menu_item_id', '=', 'menu_items.id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $query->where('sales.location_id', $locationId);
        }

        $items = $query->select(
                'menu_items.id',
                'menu_items.name',
                'menu_items.sku',
                DB::raw('SUM(sales_items.quantity) as total_quantity'),
                DB::raw('SUM(sales_items.total) as total_revenue'),
                DB::raw('COUNT(DISTINCT sales_items.sale_id) as times_sold')
            )
            ->groupBy('menu_items.id', 'menu_items.name', 'menu_items.sku')
            ->orderBy('total_revenue', 'desc')
            ->get();

        return response()->json([
            'period' => [
                'from' => $startDate,
                'to' => $endDate,
            ],
            'location_id' => $locationId,
            'items' => $items,
            'total_items' => $items->count(),
            'total_revenue' => $items->sum('total_revenue'),
            'total_quantity' => $items->sum('total_quantity'),
        ]);
    }

    public function categoryWise(Request $request)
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

        $query = DB::table('sales_items')
            ->join('sales', 'sales_items.sale_id', '=', 'sales.id')
            ->join('menu_items', 'sales_items.menu_item_id', '=', 'menu_items.id')
            ->join('item_categories', 'menu_items.category_id', '=', 'item_categories.id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $query->where('sales.location_id', $locationId);
        }

        $categories = $query->select(
                'item_categories.id',
                'item_categories.name',
                DB::raw('SUM(sales_items.quantity) as total_quantity'),
                DB::raw('SUM(sales_items.total) as total_revenue')
            )
            ->groupBy('item_categories.id', 'item_categories.name')
            ->orderBy('total_revenue', 'desc')
            ->get();

        return response()->json([
            'period' => [
                'from' => $startDate,
                'to' => $endDate,
            ],
            'location_id' => $locationId,
            'categories' => $categories,
        ]);
    }
}

