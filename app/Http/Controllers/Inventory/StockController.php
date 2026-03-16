<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    use LocationFilterTrait;

    public function __construct(private InventoryService $inventoryService)
    {
        //
    }

    /**
     * Validate location access based on user role
     * Super admin can access any location, regular users can only access their assigned location
     */
    protected function validateLocationAccess($locationId): void
    {
        $user = auth()->user();
        
        // Super admin can access any location
        if ($user->isSuperAdmin()) {
            return;
        }
        
        // Regular users can only access their assigned location
        if (!$user->location_id) {
            throw new \Exception('User must be assigned to a location');
        }
        
        if ($user->location_id != $locationId) {
            throw new \Exception('Access denied: You can only manage stock for your assigned location');
        }
    }

    public function stockIn(Request $request)
    {
        try {
            $validated = $request->validate([
                'item_id' => 'required|exists:items,id',
                'location_id' => 'nullable|exists:locations,id', // Made nullable, will be set by getLocationId()
                'quantity' => 'required|numeric|min:0.01',
                'unit_cost' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string',
            ]);

            // SECURITY: Get location_id using trait method (enforces security)
            $user = auth()->user();
            if ($user->isSuperAdmin() && $request->has('location_id') && $request->location_id) {
                $locationId = (int) $request->location_id;
            } else {
                // For non-super-admin or if location_id not provided, use user's location
                if (!$user->location_id) {
                    return response()->json([
                        'message' => 'Location is required. Please ensure your account is assigned to a location.',
                        'error' => 'Missing location_id'
                    ], 400);
                }
                $locationId = $user->location_id;
            }

            // Validate location access
            $this->validateLocationAccess($locationId);

            $itemQuantity = $this->inventoryService->updateStock(
                $validated['item_id'],
                $locationId,
                $validated['quantity'],
                'in',
                $validated['unit_cost'] ?? 0
            );

            return response()->json([
                'message' => 'Stock added successfully',
                'item_quantity' => $itemQuantity,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to add stock',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function stockOut(Request $request)
    {
        try {
            $validated = $request->validate([
                'item_id' => 'required|exists:items,id',
                'location_id' => 'nullable|exists:locations,id', // Made nullable, will be set by getLocationId()
                'quantity' => 'required|numeric|min:0.01',
                'notes' => 'nullable|string',
            ]);

            // SECURITY: Get location_id using trait method (enforces security)
            $user = auth()->user();
            if ($user->isSuperAdmin() && $request->has('location_id') && $request->location_id) {
                $locationId = (int) $request->location_id;
            } else {
                // For non-super-admin or if location_id not provided, use user's location
                if (!$user->location_id) {
                    return response()->json([
                        'message' => 'Location is required. Please ensure your account is assigned to a location.',
                        'error' => 'Missing location_id'
                    ], 400);
                }
                $locationId = $user->location_id;
            }

            // Validate location access
            $this->validateLocationAccess($locationId);

            $item = \App\Models\Item::findOrFail($validated['item_id']);
            $currentStock = $this->inventoryService->getStockQuantity(
                $validated['item_id'],
                $locationId
            );

            if ($currentStock < $validated['quantity']) {
                return response()->json([
                    'message' => 'Insufficient stock. Available: ' . $currentStock
                ], 400);
            }

            $itemQuantity = $this->inventoryService->updateStock(
                $validated['item_id'],
                $locationId,
                $validated['quantity'],
                'out'
            );

            return response()->json([
                'message' => 'Stock deducted successfully',
                'item_quantity' => $itemQuantity,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to deduct stock',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function adjust(Request $request)
    {
        try {
            $validated = $request->validate([
                'item_id' => 'required|exists:items,id',
                'location_id' => 'nullable|exists:locations,id', // Made nullable, will be set by getLocationId()
                'quantity' => 'required|numeric',
                'notes' => 'required|string',
            ]);

            // SECURITY: Get location_id using trait method (enforces security)
            $user = auth()->user();
            if ($user->isSuperAdmin() && $request->has('location_id') && $request->location_id) {
                $locationId = (int) $request->location_id;
            } else {
                // For non-super-admin or if location_id not provided, use user's location
                if (!$user->location_id) {
                    return response()->json([
                        'message' => 'Location is required. Please ensure your account is assigned to a location.',
                        'error' => 'Missing location_id'
                    ], 400);
                }
                $locationId = $user->location_id;
            }

            // Validate location access
            $this->validateLocationAccess($locationId);

            $currentStock = $this->inventoryService->getStockQuantity(
                $validated['item_id'],
                $locationId
            );

            $difference = $validated['quantity'] - $currentStock;

            if ($difference > 0) {
                $this->inventoryService->updateStock(
                    $validated['item_id'],
                    $locationId,
                    $difference,
                    'in'
                );
            } else {
                $this->inventoryService->updateStock(
                    $validated['item_id'],
                    $locationId,
                    abs($difference),
                    'out'
                );
            }

            // Create adjustment transaction
            \App\Models\InventoryTransaction::create([
                'item_id' => $validated['item_id'],
                'location_id' => $locationId,
                'transaction_type' => 'adjustment',
                'quantity' => abs($difference),
                'notes' => $validated['notes'],
                'user_id' => auth()->id(),
            ]);

            return response()->json(['message' => 'Stock adjusted successfully']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to adjust stock',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function transfer(Request $request)
    {
        try {
            $validated = $request->validate([
                'item_id' => 'required|exists:items,id',
                'from_location_id' => 'required|exists:locations,id',
                'to_location_id' => 'required|exists:locations,id',
                'quantity' => 'required|numeric|min:0.01',
                'reason' => 'nullable|string',
            ]);

            $user = auth()->user();
            $fromLocationId = (int) $validated['from_location_id'];
            $toLocationId = (int) $validated['to_location_id'];

            // SECURITY: Validate location access
            // Super admin can transfer between any locations
            // Regular users can only transfer FROM their assigned location
            if (!$user->isSuperAdmin()) {
                if (!$user->location_id) {
                    return response()->json([
                        'message' => 'Location is required. Please ensure your account is assigned to a location.',
                        'error' => 'Missing location_id'
                    ], 400);
                }
                
                // Regular users can only transfer FROM their assigned location
                if ($user->location_id != $fromLocationId) {
                    return response()->json([
                        'message' => 'Access denied: You can only transfer stock from your assigned location',
                        'error' => 'Unauthorized location access'
                    ], 403);
                }
            } else {
                // Super admin: validate both locations exist
                $this->validateLocationAccess($fromLocationId);
            }

            $currentStock = $this->inventoryService->getStockQuantity(
                $validated['item_id'],
                $fromLocationId
            );

            if ($currentStock < $validated['quantity']) {
                return response()->json([
                    'message' => 'Insufficient stock for transfer. Available: ' . $currentStock
                ], 400);
            }

            // Deduct from source
            $this->inventoryService->updateStock(
                $validated['item_id'],
                $fromLocationId,
                $validated['quantity'],
                'out'
            );

            // Add to destination
            $this->inventoryService->updateStock(
                $validated['item_id'],
                $toLocationId,
                $validated['quantity'],
                'in'
            );

            // Create stock movement record
            \App\Models\StockMovement::create([
                'item_id' => $validated['item_id'],
                'from_location_id' => $fromLocationId,
                'to_location_id' => $toLocationId,
                'quantity' => $validated['quantity'],
                'reason' => $validated['reason'] ?? 'Stock transfer',
                'user_id' => auth()->id(),
            ]);

            return response()->json(['message' => 'Stock transferred successfully']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to transfer stock',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function getStock($itemId, $locationId)
    {
        $quantity = $this->inventoryService->getStockQuantity($itemId, $locationId);

        $itemQuantity = \App\Models\ItemQuantity::where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->whereNull('stock_location_id')
            ->first();

        $costPrice = $itemQuantity && $itemQuantity->cost_price > 0
            ? (float) $itemQuantity->cost_price
            : (\App\Models\Item::find($itemId)?->cost_price ?? 0);

        return response()->json([
            'item_id' => $itemId,
            'location_id' => $locationId,
            'quantity' => $quantity,
            'cost_price' => $costPrice,
        ]);
    }

    public function getLowStockItems(Request $request)
    {
        // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
        $locationId = $this->getLocationId($request);
        
        $items = $this->inventoryService->getLowStockItems($locationId);

        // Enhance response with stock details (branch-scoped when location_id provided)
        $enhancedItems = $items->map(function ($item) use ($locationId) {
            $quantity = $locationId
                ? ($item->quantities->where('location_id', $locationId)->sum('quantity') ?? 0)
                : ($item->quantities->sum('quantity') ?? 0);

            return [
                'id' => $item->id,
                'name' => $item->name,
                'sku' => $item->sku,
                'unit' => $item->unit,
                'current_quantity' => $quantity,
                'low_stock_threshold' => $item->low_stock_threshold,
                'cost_price' => $item->cost_price,
                'status' => $quantity <= 0 ? 'out-of-stock' : 'low',
            ];
        });

        return response()->json($enhancedItems);
    }

    public function getTransactions(Request $request)
    {
        $query = \App\Models\InventoryTransaction::with(['item', 'location', 'user', 'revertedBy'])
            ->whereIn('transaction_type', ['in', 'out']);

        // SECURITY: Apply location filter using trait
        $this->applyLocationFilter($query, $request);

        // Filter by transaction type
        if ($request->has('transaction_type') && $request->transaction_type) {
            $query->where('transaction_type', $request->transaction_type);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search by item name or SKU
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->whereHas('item', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $page = $request->get('page', 1);
        
        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        $transactions = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $transactions->items(),
            'pagination' => [
                'total' => $transactions->total(),
                'per_page' => $transactions->perPage(),
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
            ]
        ]);
    }

    public function updateTransaction(Request $request, $id)
    {
        $transaction = \App\Models\InventoryTransaction::findOrFail($id);
        
        // Check if transaction can be edited (not reverted)
        if ($transaction->reverted_at) {
            return response()->json([
                'message' => 'Cannot edit a reverted transaction'
            ], 400);
        }

        $validated = $request->validate([
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Calculate the difference
        $oldQuantity = $transaction->quantity;
        $newQuantity = $validated['quantity'];
        $difference = $newQuantity - $oldQuantity;

        // Update stock based on transaction type
        if ($transaction->transaction_type === 'in') {
            if ($difference > 0) {
                // Need to add more stock
                $this->inventoryService->updateStock(
                    $transaction->item_id,
                    $transaction->location_id,
                    $difference,
                    'in',
                    $validated['unit_cost'] ?? $transaction->unit_cost
                );
            } elseif ($difference < 0) {
                // Need to remove stock
                $this->inventoryService->updateStock(
                    $transaction->item_id,
                    $transaction->location_id,
                    abs($difference),
                    'out'
                );
            }
        } else { // transaction_type === 'out'
            if ($difference > 0) {
                // Need to remove more stock
                $currentStock = $this->inventoryService->getStockQuantity(
                    $transaction->item_id,
                    $transaction->location_id
                );
                if ($currentStock < $difference) {
                    return response()->json([
                        'message' => 'Insufficient stock. Available: ' . $currentStock
                    ], 400);
                }
                $this->inventoryService->updateStock(
                    $transaction->item_id,
                    $transaction->location_id,
                    $difference,
                    'out'
                );
            } elseif ($difference < 0) {
                // Need to add back stock
                $this->inventoryService->updateStock(
                    $transaction->item_id,
                    $transaction->location_id,
                    abs($difference),
                    'in',
                    $validated['unit_cost'] ?? $transaction->unit_cost
                );
            }
        }

        // Update transaction record
        $transaction->update([
            'quantity' => $validated['quantity'],
            'unit_cost' => $validated['unit_cost'] ?? $transaction->unit_cost,
            'notes' => $validated['notes'] ?? $transaction->notes,
        ]);

        return response()->json([
            'message' => 'Transaction updated successfully',
            'transaction' => $transaction->load(['item', 'location', 'user'])
        ]);
    }

    public function revertTransaction($id)
    {
        $transaction = \App\Models\InventoryTransaction::findOrFail($id);
        try {
            $this->inventoryService->revertTransaction($transaction);
            return response()->json([
                'message' => 'Transaction reverted successfully',
                'transaction' => $transaction->load(['item', 'location', 'user'])
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
