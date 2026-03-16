<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FinancialDashboardController extends Controller
{
    use LocationFilterTrait;

    public function dashboard(Request $request)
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

        // Expenses
        $expenseQuery = \App\Models\Expense::whereBetween('expense_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $expenseQuery->where('location_id', $locationId);
        }
        
        $expenses = $expenseQuery->sum('amount');

        // Cost of goods sold - calculated from recipe ingredients consumed
        // Get all sales items for the period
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
                        // Calculate cost: (ingredient_quantity / recipe_yield) * sale_quantity * ingredient_cost_price
                        $ingredientCost = ($ingredient->quantity / $recipe->yield_quantity) * $saleItem->quantity * ($ingredientItem->cost_price ?? 0);
                        $cogs += $ingredientCost;
                    }
                }
            }
        }

        // Salary payments
        $salaryQuery = \App\Models\SalaryPayment::where('status', 'paid')
            ->whereBetween('payment_date', [$startDate, $endDate]);
        
        if ($locationId) {
            $salaryQuery->where('location_id', $locationId);
        }
        
        $salaries = $salaryQuery->sum('net_salary');

        // Total expenses including salaries
        $totalExpenses = $expenses + $salaries;

        // Profit calculations
        $grossProfit = $revenue - $cogs;
        $netProfit = $grossProfit - $totalExpenses;

        // Branch-wise breakdown: always load so "Branch wise reports" section has data
        $branchBreakdown = [];
        $user = auth()->user();
        $branches = collect();

        if ($user->isSuperAdmin()) {
            if ($locationId) {
                $branches = \App\Models\Location::select('id', 'name')
                    ->where('status', 'active')
                    ->where('id', $locationId)
                    ->get();
            } else {
                $branches = \App\Models\Location::select('id', 'name')
                    ->where('status', 'active')
                    ->get();
            }
        } else {
            if ($user->location_id) {
                $branches = \App\Models\Location::select('id', 'name')
                    ->where('status', 'active')
                    ->where('id', $user->location_id)
                    ->get();
            }
        }

        if ($branches->isNotEmpty()) {
            $branchIds = $branches->pluck('id')->toArray();

            $branchRevenues = \App\Models\Sale::whereIn('location_id', $branchIds)
                ->where('status', 'completed')
                ->whereBetween('sale_date', [$startDate, $endDate])
                ->selectRaw('location_id, COALESCE(SUM(total), 0) as revenue')
                ->groupBy('location_id')
                ->get()
                ->keyBy('location_id');

            $branchExpenses = \App\Models\Expense::whereIn('location_id', $branchIds)
                ->whereBetween('expense_date', [$startDate, $endDate])
                ->selectRaw('location_id, COALESCE(SUM(amount), 0) as expenses')
                ->groupBy('location_id')
                ->get()
                ->keyBy('location_id');

            $branchSalaries = \App\Models\SalaryPayment::whereIn('location_id', $branchIds)
                ->where('status', 'paid')
                ->whereBetween('payment_date', [$startDate, $endDate])
                ->selectRaw('location_id, COALESCE(SUM(net_salary), 0) as salaries')
                ->groupBy('location_id')
                ->get()
                ->keyBy('location_id');

            foreach ($branches as $branch) {
                $branchRevenue = $branchRevenues->get($branch->id)?->revenue ?? 0;
                $branchExpensesVal = $branchExpenses->get($branch->id)?->expenses ?? 0;
                $branchSalariesVal = $branchSalaries->get($branch->id)?->salaries ?? 0;
                $branchTotalExpenses = $branchExpensesVal + $branchSalariesVal;

                $branchBreakdown[] = [
                    'location_id' => $branch->id,
                    'location_name' => $branch->name,
                    'revenue' => $branchRevenue,
                    'expenses' => $branchExpensesVal,
                    'salaries' => $branchSalariesVal,
                    'total_expenses' => $branchTotalExpenses,
                    'profit' => $branchRevenue - $branchTotalExpenses,
                ];
            }
        }

        // Daily trends (last 30 days)
        $dailyTrends = [];
        $currentDate = Carbon::parse($startDate);
        $endDateObj = Carbon::parse($endDate);
        
        while ($currentDate <= $endDateObj && count($dailyTrends) < 30) {
            $dayRevenueQuery = \App\Models\Sale::where('status', 'completed')
                ->whereDate('sale_date', $currentDate->toDateString());
            
            $dayExpensesQuery = \App\Models\Expense::whereDate('expense_date', $currentDate->toDateString());
            
            if ($locationId) {
                $dayRevenueQuery->where('location_id', $locationId);
                $dayExpensesQuery->where('location_id', $locationId);
            }
            
            $dailyTrends[] = [
                'date' => $currentDate->toDateString(),
                'revenue' => $dayRevenueQuery->sum('total'),
                'expenses' => $dayExpensesQuery->sum('amount'),
            ];
            
            $currentDate->addDay();
        }

        return response()->json([
            'period' => [
                'from' => $startDate,
                'to' => $endDate,
            ],
            'location_id' => $locationId,
            'summary' => [
                'revenue' => $revenue,
                'cost_of_goods_sold' => $cogs,
                'gross_profit' => $grossProfit,
                'expenses' => $expenses,
                'salaries' => $salaries,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
                'profit_margin' => $revenue > 0 ? ($netProfit / $revenue) * 100 : 0,
            ],
            'branch_breakdown' => $branchBreakdown,
            'daily_trends' => $dailyTrends,
        ]);
    }
}
