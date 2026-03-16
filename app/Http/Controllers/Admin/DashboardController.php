<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use LocationFilterTrait;

    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $locationId = $this->getLocationId($request);
            $today = now()->toDateString();
            $isSuperAdmin = $user->isSuperAdmin();

            $response = $this->buildDashboardData($user, $locationId, $today, $isSuperAdmin);

            return response()->json($response);
        } catch (\Exception $e) {
            \Log::error('Dashboard error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Failed to retrieve dashboard data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function buildDashboardData($user, $locationId, $today, $isSuperAdmin): array
    {
        // OPTIMIZATION: Build base query conditions once
        $locationCondition = $locationId 
            ? ['location_id' => $locationId]
            : (!$isSuperAdmin ? ['location_id' => $user->location_id] : []);

        // OPTIMIZATION: Use single query with selectRaw for aggregations
        $salesStats = \App\Models\Sale::whereDate('sale_date', $today)
            ->where('status', 'completed')
            ->when(!empty($locationCondition), function ($q) use ($locationCondition) {
                $q->where($locationCondition);
            })
            ->selectRaw('COALESCE(SUM(total), 0) as total_sales, COUNT(*) as total_orders')
            ->first();

        $todaySales = $salesStats->total_sales ?? 0;
        $todayOrders = $salesStats->total_orders ?? 0;

        // Pending kitchen orders
        $pendingOrders = \App\Models\KitchenOrder::whereIn('status', ['pending', 'preparing', 'cooking'])
            ->when(!empty($locationCondition), function ($q) use ($locationCondition) {
                $q->where($locationCondition);
            })
            ->count();

        // OPTIMIZATION: Low stock items - optimized direct query (skip slow repository method)
        $lowStockCount = 0;
        $lowStockList = collect();
        
        try {
            $locId = $locationId ?? $user->location_id;
            
            // OPTIMIZATION: Direct optimized query instead of repository method
            // Join items with item_quantities and filter in SQL
            $lowStockQuery = \App\Models\Item::select('items.id', 'items.name', 'items.low_stock_threshold', 'items.unit')
                ->join('item_quantities', function ($join) use ($locId) {
                    $join->on('items.id', '=', 'item_quantities.item_id')
                         ->where('item_quantities.location_id', '=', $locId);
                })
                ->where('items.track_quantity', true)
                ->where('items.status', 'active')
                ->whereColumn('item_quantities.quantity', '<=', 'items.low_stock_threshold')
                ->where('item_quantities.quantity', '>=', 0) // Not out of stock
                ->selectRaw('item_quantities.quantity as current_quantity')
                ->limit(10); // Limit to 10 for performance
            
            $lowStockItems = $lowStockQuery->get();
            $lowStockCount = $lowStockItems->count();
            
            $lowStockList = $lowStockItems->take(5)->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'current_quantity' => $item->current_quantity ?? 0,
                    'threshold' => $item->low_stock_threshold,
                    'unit' => $item->unit,
                ];
            });
        } catch (\Exception $e) {
            // If low stock query fails, continue without it (non-critical)
            \Log::warning('Low stock items query failed: ' . $e->getMessage());
        }

        // Item quantities are already loaded in the JOIN query above, no need to query again

        // OPTIMIZATION: Don't load recent sales for dashboard (not displayed, saves query)
        // Recent sales removed - not used in dashboard view

        $response = [
            'today_sales' => $todaySales,
            'today_orders' => $todayOrders,
            'pending_kitchen_orders' => $pendingOrders,
            'low_stock_items' => $lowStockCount,
            'low_stock_items_list' => $lowStockList,
            'location_id' => $locationId,
            'is_superadmin' => $isSuperAdmin,
        ];

        // OPTIMIZATION: Batch load branch breakdown for super admin (single query instead of N+1)
        if ($isSuperAdmin && !$locationId) {
            $branches = \App\Models\Location::where('status', 'active')
                ->select('id', 'name')
                ->get();
            
            $branchIds = $branches->pluck('id')->toArray();
            
            // OPTIMIZATION: Single query for all branch sales/orders
            $branchStats = \App\Models\Sale::whereDate('sale_date', $today)
                ->where('status', 'completed')
                ->whereIn('location_id', $branchIds)
                ->selectRaw('location_id, COALESCE(SUM(total), 0) as total_sales, COUNT(*) as total_orders')
                ->groupBy('location_id')
                ->get()
                ->keyBy('location_id');
            
            $branchData = $branches->map(function ($branch) use ($branchStats) {
                $stats = $branchStats->get($branch->id);
                return [
                    'location_id' => $branch->id,
                    'location_name' => $branch->name,
                    'today_sales' => $stats ? $stats->total_sales : 0,
                    'today_orders' => $stats ? $stats->total_orders : 0,
                ];
            })->toArray();
            
            $response['branch_breakdown'] = $branchData;
        }

        $response['user_locations'] = \App\Models\Location::where('status', 'active')
            ->select('id', 'name', 'code')
            ->get();

        // OPTIMIZATION: Total users count (lightweight query)
        $usersQuery = \App\Models\User::query();
        if (!empty($locationCondition)) {
            $usersQuery->where($locationCondition);
        }
        $totalUsers = $usersQuery->count();
        $response['total_users'] = $totalUsers;

        // OPTIMIZATION: Employee statistics - use count only, no need to load full data
        $employeeQuery = \App\Models\Employee::query();
        if (!empty($locationCondition)) {
            $employeeQuery->where($locationCondition);
        }
        $totalEmployees = $employeeQuery->count();
        $activeEmployees = (clone $employeeQuery)->where('status', 'active')->count();

        // OPTIMIZATION: Attendance stats - single query with conditional aggregation
        $attendanceStats = \App\Models\Attendance::whereDate('date', $today)
            ->when(!empty($locationCondition), function ($q) use ($locationCondition) {
                $q->where($locationCondition);
            })
            ->selectRaw('
                SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent_count
            ')
            ->first();
        
        $todayPresent = $attendanceStats->present_count ?? 0;
        $todayAbsent = $attendanceStats->absent_count ?? 0;

        // OPTIMIZATION: Advance payments - single query
        $advanceStats = \App\Models\AdvancePayment::where('status', 'pending')
            ->when(!empty($locationCondition), function ($q) use ($locationCondition) {
                $q->where($locationCondition);
            })
            ->selectRaw('COUNT(*) as pending_count, COALESCE(SUM(amount), 0) as pending_amount')
            ->first();
        
        $pendingAdvances = $advanceStats->pending_count ?? 0;
        $pendingAdvanceAmount = $advanceStats->pending_amount ?? 0;

        // OPTIMIZATION: Salary stats - single query
        $currentMonth = now()->month;
        $currentYear = now()->year;
        $salaryStats = \App\Models\SalaryPayment::where('salary_month', $currentMonth)
            ->where('salary_year', $currentYear)
            ->when(!empty($locationCondition), function ($q) use ($locationCondition) {
                $q->where($locationCondition);
            })
            ->selectRaw('
                SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_count,
                COALESCE(SUM(CASE WHEN status = "paid" THEN net_salary ELSE 0 END), 0) as total_amount
            ')
            ->first();
        
        $paidSalaries = $salaryStats->paid_count ?? 0;
        $pendingSalaries = $salaryStats->pending_count ?? 0;
        $totalSalaryAmount = $salaryStats->total_amount ?? 0;

        $response['employees'] = [
            'total' => $totalEmployees,
            'active' => $activeEmployees,
        ];

        $response['attendance'] = [
            'today_present' => $todayPresent,
            'today_absent' => $todayAbsent,
        ];

        $response['advances'] = [
            'pending_count' => $pendingAdvances,
            'pending_amount' => $pendingAdvanceAmount,
        ];

        $response['salaries'] = [
            'month' => $currentMonth,
            'year' => $currentYear,
            'paid_count' => $paidSalaries,
            'pending_count' => $pendingSalaries,
            'total_amount' => $totalSalaryAmount,
        ];

        return $response;
    }

    public function getEmployees(Request $request)
    {
        try {
            $user = auth()->user();
        $locationId = $request->get('location_id');
        $isSuperAdmin = $user->isSuperAdmin();

        if (!$isSuperAdmin) {
            $locationId = $user->location_id;
        }

        // OPTIMIZATION: Load only needed fields and eager load relationships
        $userQuery = \App\Models\User::with([
            'location:id,name,code'
        ])
        ->select('id', 'name', 'email', 'phone', 'location_id', 'status', 'salary', 'joining_date')
        ->where('status', 'active');

        if ($locationId) {
            $userQuery->where('location_id', $locationId);
        }

        $users = $userQuery->get();

        // OPTIMIZATION: Batch create/update employees to avoid N+1 queries
        $personEmails = $users->pluck('email')->toArray();
        $existingPersons = \App\Models\Person::whereIn('email', $personEmails)
            ->get()
            ->keyBy('email');
        
        $existingEmployees = \App\Models\Employee::whereIn('person_id', $existingPersons->pluck('id'))
            ->with('person')
            ->get()
            ->keyBy('person_id');

        // Format users as employees
        $employees = $users->map(function ($user) use ($existingPersons, $existingEmployees) {
            // Check if employee already exists for this user
            $nameParts = explode(' ', $user->name, 2);
            $firstName = $nameParts[0] ?? $user->name;
            $lastName = $nameParts[1] ?? '';

            // OPTIMIZATION: Use pre-loaded persons and employees
            $person = $existingPersons->get($user->email);
            
            if (!$person) {
                $person = \App\Models\Person::create([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ]);
                $existingPersons->put($user->email, $person);
            }

            // OPTIMIZATION: Use pre-loaded employees
            $employee = $existingEmployees->get($person->id);
            
            if (!$employee) {
                // Create employee from user
                $employee = \App\Models\Employee::create([
                    'person_id' => $person->id,
                    'employee_number' => 'USR-' . str_pad($user->id, 6, '0', STR_PAD_LEFT),
                    'location_id' => $user->location_id,
                    'hire_date' => $user->joining_date ?? now(),
                    'salary' => $user->salary ?? 0,
                    'status' => $user->status === 'active' ? 'active' : 'inactive',
                ]);
            } else {
                // Update employee salary from user if user has salary set
                if ($user->salary && $user->salary > 0) {
                    $employee->salary = $user->salary;
                }
                // Update location if changed
                if ($user->location_id != $employee->location_id) {
                    $employee->location_id = $user->location_id;
                }
                // Update status if changed
                $newStatus = $user->status === 'active' ? 'active' : 'inactive';
                if ($employee->status != $newStatus) {
                    $employee->status = $newStatus;
                }
                // Save if any changes
                if ($employee->isDirty()) {
                    $employee->save();
                }
            }

            return $employee->load(['person', 'location']);
        });

            return response()->json($employees);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve employees',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

