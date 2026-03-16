<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ReceivingController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    public function __construct(private InventoryService $inventoryService)
    {
        //
    }

    public function index(Request $request)
    {
        try {
            $params = $this->parseDataTableParams($request);
            list($page, $perPage) = $this->getPaginationParams($request);

            $query = \App\Models\Receiving::with(['purchaseOrder.supplier', 'items.item']);

            // SECURITY: Apply location filter using trait
            $this->applyLocationFilter($query, $request);

            // Apply search
            if ($params['search']) {
                $this->applySearch($query, $params['search'], [
                    'receiving_number',
                    'purchaseOrder.po_number',
                    'notes'
                ]);
            }

            // Apply filters
            $this->applyFilters($query, $request, [
                'status' => 'status',
                'purchase_order_id' => 'purchase_order_id'
            ]);

            // Apply date range
            $this->applyDateRange($query, $params['date_from'], $params['date_to'], 'receiving_date');

            // Apply sorting
            $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

            // Default sort
            if (!$params['sort_by']) {
                $query->orderBy('receiving_date', 'desc');
            }

            $receivings = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json($this->formatDataTableResponse($receivings));
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve receivings',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'purchase_order_id' => 'required|exists:purchase_orders,id',
                'receiving_date' => 'required|date',
                'items' => 'required|array|min:1',
                'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.unit_cost' => 'required|numeric|min:0',
                'items.*.expiry_date' => 'nullable|date',
                'notes' => 'nullable|string',
            ]);

            // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
            $locationId = $this->getLocationId($request);
            if (!$locationId) {
                return response()->json([
                    'message' => 'Location is required. Please ensure your account is assigned to a location.',
                ], 400);
            }

            return DB::transaction(function () use ($validated, $locationId) {
                $purchaseOrder = \App\Models\PurchaseOrder::findOrFail($validated['purchase_order_id']);
                $receivingNumber = 'REC-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

                $receiving = \App\Models\Receiving::create([
                    'purchase_order_id' => $validated['purchase_order_id'],
                    'location_id' => $locationId,
                    'receiving_number' => $receivingNumber,
                    'receiving_date' => $validated['receiving_date'],
                    'status' => 'pending',
                    'received_by' => auth()->id(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($validated['items'] as $itemData) {
                    $purchaseItem = \App\Models\PurchaseItem::findOrFail($itemData['purchase_item_id']);
                    $unitCost = $itemData['unit_cost'] ?? $purchaseItem->price ?? $purchaseItem->unit_cost;

                    $receiving->items()->create([
                        'purchase_item_id' => $itemData['purchase_item_id'],
                        'item_id' => $purchaseItem->item_id,
                        'quantity' => $itemData['quantity'],
                        'unit_cost' => $unitCost,
                        'expiry_date' => $itemData['expiry_date'] ?? null,
                    ]);

                    // Always add stock at receiving branch (creates item_quantity if missing)
                    $this->inventoryService->updateStock(
                        $purchaseItem->item_id,
                        $locationId,
                        $itemData['quantity'],
                        'in',
                        $unitCost
                    );

                    $purchaseItem->increment('received_quantity', $itemData['quantity']);
                }

                $purchaseOrder->load('items');
                $totalReceived = $purchaseOrder->items->sum('received_quantity');
                $totalOrdered = $purchaseOrder->items->sum(fn ($i) => $i->supplier_qty ?? $i->required_qty ?? $i->quantity);

                if ($totalReceived >= $totalOrdered && $totalOrdered > 0) {
                    $purchaseOrder->update(['status' => \App\Models\PurchaseOrder::STATUS_COMPLETED]);
                } elseif ($totalReceived > 0) {
                    $purchaseOrder->update(['status' => \App\Models\PurchaseOrder::STATUS_RECEIVED]);
                }

                $receiving->update(['status' => 'completed']);

                return response()->json([
                    'message' => 'Goods received successfully',
                    'receiving' => $receiving->load('items.item'),
                ], 201);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Purchase order or item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to receive goods',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        try {
            $receiving = \App\Models\Receiving::with(['purchaseOrder', 'items.item', 'receiver'])
                ->findOrFail($id);

            return response()->json($receiving);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Receiving not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve receiving',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
