<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    use LocationFilterTrait;

    public function profitLoss(Request $request)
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

        // Revenue from sales
        $revenueQuery = \App\Models\Sale::where('status', 'completed')
            ->whereBetween('sale_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $revenueQuery->where('location_id', $locationId);
        }
        
        $revenue = $revenueQuery->sum('total');

        // Cost of goods sold - calculated from recipe ingredients consumed
        $salesItemsQuery = DB::table('sales_items')
            ->join('sales', 'sales_items.sale_id', '=', 'sales.id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sale_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $salesItemsQuery->where('sales.location_id', $locationId);
        }
        
        $salesItems = $salesItemsQuery->select('sales_items.menu_item_id', 'sales_items.quantity', 'sales.location_id')
            ->get();
        
        // OPTIMIZATION: Batch load all menu items with recipes to avoid N+1 queries
        $menuItemIds = $salesItems->pluck('menu_item_id')->unique()->toArray();
        $menuItems = \App\Models\MenuItem::with(['recipe.ingredients.ingredient'])
            ->whereIn('id', $menuItemIds)
            ->get()
            ->keyBy('id');
        
        $cogs = 0;
        foreach ($salesItems as $saleItem) {
            $menuItem = $menuItems->get($saleItem->menu_item_id);
            
            if ($menuItem && $menuItem->recipe) {
                $recipe = $menuItem->recipe;
                foreach ($recipe->ingredients as $ingredient) {
                    $ingredientItem = $ingredient->ingredient;
                    if ($ingredientItem) {
                        $ingredientCost = ($ingredient->quantity / $recipe->yield_quantity) * $saleItem->quantity * ($ingredientItem->cost_price ?? 0);
                        $cogs += $ingredientCost;
                    }
                }
            }
        }

        // Expenses
        $expenseQuery = \App\Models\Expense::whereBetween('expense_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $expenseQuery->where('location_id', $locationId);
        }
        
        $expenses = $expenseQuery->sum('amount');

        // Gross profit
        $grossProfit = $revenue - $cogs;

        // Net profit
        $netProfit = $grossProfit - $expenses;

        return response()->json([
            'period' => [
                'from' => $startDate,
                'to' => $endDate,
            ],
            'location_id' => $locationId,
            'revenue' => $revenue,
            'cost_of_goods_sold' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'net_profit' => $netProfit,
            'profit_margin' => $revenue > 0 ? ($netProfit / $revenue) * 100 : 0,
        ]);
    }

    public function expenseReport(Request $request)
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

        $query = \App\Models\Expense::with('category')
            ->whereBetween('expense_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $expenses = $query->get()
            ->groupBy('category.name')
            ->map(function ($categoryExpenses) {
                return [
                    'category' => $categoryExpenses->first()->category->name,
                    'count' => $categoryExpenses->count(),
                    'total' => $categoryExpenses->sum('amount'),
                    'expenses' => $categoryExpenses,
                ];
            })
            ->values();

        $totalExpenses = $expenses->sum('total');

        return response()->json([
            'period' => [
                'from' => $startDate,
                'to' => $endDate,
            ],
            'location_id' => $locationId,
            'total_expenses' => $totalExpenses,
            'by_category' => $expenses,
        ]);
    }
}

