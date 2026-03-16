<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use Illuminate\Http\Request;

class TableController extends Controller
{
    use LocationFilterTrait;

    public function index(Request $request)
    {
        try {
            // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
            $locationId = $this->getLocationId($request);
            
            if (!$locationId) {
                return response()->json([
                    'tables' => [],
                    'active_count' => 0,
                ]);
            }
            
            // Get active tables (tables with pending/suspended sales)
            $activeTablesQuery = \App\Models\Sale::where('location_id', $locationId)
                ->whereIn('status', ['pending'])
                ->whereNotNull('table_number')
                ->select('table_number')
                ->distinct();
            
            $activeTables = $activeTablesQuery->pluck('table_number');

            $suspendedTablesQuery = \App\Models\SaleSuspended::where('location_id', $locationId)
                ->whereNotNull('table_number')
                ->select('table_number')
                ->distinct();
            
            $suspendedTables = $suspendedTablesQuery->pluck('table_number');

            $allTables = $activeTables->merge($suspendedTables)->unique()->values();

            return response()->json([
                'tables' => $allTables,
                'active_count' => $activeTables->count(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading tables: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Failed to retrieve tables',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getTableOrders(Request $request, $tableNumber)
    {
        try {
            $user = auth()->user();
            
            // Super admin can filter by location_id, admin uses their own location
            $locationId = null;
            if ($user->isSuperAdmin() && $request->has('location_id') && $request->get('location_id')) {
                $locationId = (int) $request->get('location_id');
            } else {
                $locationId = $user->location_id ? (int) $user->location_id : null;
            }
            
            if (!$locationId) {
                return response()->json([
                    'sales' => [],
                    'suspended' => [],
                ]);
            }

            $sales = \App\Models\Sale::with(['items.menuItem', 'payments'])
                ->where('location_id', $locationId)
                ->where('table_number', $tableNumber)
                ->whereIn('status', ['pending', 'completed'])
                ->get();

            $suspended = \App\Models\SaleSuspended::with('items.menuItem')
                ->where('location_id', $locationId)
                ->where('table_number', $tableNumber)
                ->get();

            return response()->json([
                'sales' => $sales,
                'suspended' => $suspended,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading table orders: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Failed to retrieve table orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}


