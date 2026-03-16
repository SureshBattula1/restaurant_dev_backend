<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Events\PurchaseOrderCreated;
use App\Events\PurchaseOrderUpdated;
use App\Jobs\SendSupplierOrderLinkJob;
use App\Services\InventoryService;
use App\Services\PurchaseOrderConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseOrderController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    public function __construct(private InventoryService $inventoryService) {}

    public function dashboard(Request $request)
    {
        try {
            $query = \App\Models\PurchaseOrder::query();
            $this->applyLocationFilter($query, $request);

            $pending = (clone $query)->whereIn('status', [
                \App\Models\PurchaseOrder::STATUS_SENT_TO_SUPPLIER,
                \App\Models\PurchaseOrder::STATUS_SUPPLIER_SUBMITTED,
            ])->count();

            $confirmed = (clone $query)->where('status', \App\Models\PurchaseOrder::STATUS_CONFIRMED)->count();
            $received = (clone $query)->whereIn('status', [
                \App\Models\PurchaseOrder::STATUS_RECEIVED,
                \App\Models\PurchaseOrder::STATUS_COMPLETED,
            ])->count();

            $totalCost = (clone $query)->whereIn('status', [
                \App\Models\PurchaseOrder::STATUS_CONFIRMED,
                \App\Models\PurchaseOrder::STATUS_RECEIVED,
                \App\Models\PurchaseOrder::STATUS_COMPLETED,
            ])->sum('total');

            return response()->json([
                'pending' => $pending,
                'confirmed' => $confirmed,
                'received' => $received,
                'total_purchase_cost' => round($totalCost, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            $params = $this->parseDataTableParams($request);
            list($page, $perPage) = $this->getPaginationParams($request);

            // OPTIMIZATION: Load only needed fields
            $query = \App\Models\PurchaseOrder::with([
                'supplier:id,person_id',
                'supplier.person:id,first_name,last_name,email,phone',
                'items:id,purchase_order_id,item_id,quantity,required_qty,supplier_qty,price,unit_cost,tax_rate,subtotal',
                'items.item:id,name,sku,unit'
            ])
            ->select('id', 'supplier_id', 'location_id', 'po_number', 'order_date', 
                     'expected_date', 'status', 'subtotal', 'tax', 'total', 
                     'notes', 'secure_token', 'created_at', 'updated_at');

            // Apply location filter using trait
            $this->applyLocationFilter($query, $request);

            // Apply search
            if ($params['search']) {
                $this->applySearch($query, $params['search'], [
                    'po_number',
                    'supplier.person.first_name',
                    'supplier.person.last_name',
                    'notes'
                ]);
            }

            // Apply filters
            $this->applyFilters($query, $request, [
                'status' => 'status',
                'supplier_id' => 'supplier_id'
            ]);

            // Apply date range
            $this->applyDateRange($query, $params['date_from'], $params['date_to'], 'order_date');

            // Apply sorting
            $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

            // Default sort
            if (!$params['sort_by']) {
                $query->orderBy('order_date', 'desc');
            }

            $orders = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json($this->formatDataTableResponse($orders));
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve purchase orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'expected_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string',
        ]);

        // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
        // For super admin: location_id can come from request body; for others: from user's assignment
        $locationId = $this->getLocationId($request);
        if (!$locationId) {
            return response()->json([
                'message' => 'Location is required. Please select a location (Super Admin) or ensure your account is assigned to a location.',
            ], 400);
        }
        $poNumber = 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        $secureToken = Str::random(64);
        $tokenExpiresAt = now()->addDays(7);

        $subtotal = 0;
        $tax = 0;

        $purchaseOrder = \App\Models\PurchaseOrder::create([
            'supplier_id' => $validated['supplier_id'],
            'location_id' => $locationId,
            'po_number' => $poNumber,
            'order_date' => $validated['order_date'],
            'expected_date' => $validated['expected_date'] ?? null,
            'status' => \App\Models\PurchaseOrder::STATUS_CREATED,
            'secure_token' => $secureToken,
            'token_expires_at' => $tokenExpiresAt,
            'created_by' => auth()->id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        foreach ($validated['items'] as $itemData) {
            $qty = $itemData['quantity'] ?? $itemData['required_qty'] ?? 0;
            $unitCost = $itemData['unit_cost'] ?? 0;
            $itemSubtotal = $qty * $unitCost;
            $itemTax = ($itemSubtotal * ($itemData['tax_rate'] ?? 0)) / 100;
            $itemTotal = $itemSubtotal + $itemTax;

            $subtotal += $itemSubtotal;
            $tax += $itemTax;

            $purchaseOrder->items()->create([
                'item_id' => $itemData['item_id'],
                'quantity' => $qty,
                'required_qty' => $qty,
                'unit_cost' => $unitCost,
                'tax_rate' => $itemData['tax_rate'] ?? 0,
                'subtotal' => $itemSubtotal,
                'tax' => $itemTax,
                'total' => $itemTotal,
            ]);
        }

        $purchaseOrder->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
        ]);

        event(new PurchaseOrderCreated($purchaseOrder->fresh()));

            return response()->json([
                'message' => 'Purchase order created successfully',
                'purchase_order' => $purchaseOrder->load('items.item', 'supplier'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create purchase order',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        try {
            $order = \App\Models\PurchaseOrder::with(['supplier.person', 'items.item', 'receivings'])
                ->findOrFail($id);

            return response()->json($order);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Purchase order not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve purchase order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function sendToSupplier($id)
    {
        try {
            $order = \App\Models\PurchaseOrder::with('supplier.person')->findOrFail($id);
            $this->authorizeLocation($order);

            if ($order->status !== \App\Models\PurchaseOrder::STATUS_CREATED) {
                return response()->json(['message' => 'Order can only be sent when status is CREATED'], 400);
            }

            $order->update(['status' => \App\Models\PurchaseOrder::STATUS_SENT_TO_SUPPLIER]);
            // Use dispatchSync so WhatsApp sends immediately without requiring queue worker
            SendSupplierOrderLinkJob::dispatchSync($order);

            event(new PurchaseOrderUpdated($order->fresh()));

            return response()->json([
                'message' => 'Order sent to supplier successfully',
                'supplier_link' => config('app.frontend_url', config('app.url')) . '/supplier-order/' . $order->secure_token,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Purchase order not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage(), 'error' => $e->getMessage()], 400);
        }
    }

    public function confirm($id)
    {
        try {
            $order = \App\Models\PurchaseOrder::with('items')->findOrFail($id);
            $this->authorizeLocation($order);

            if ($order->status !== \App\Models\PurchaseOrder::STATUS_SUPPLIER_SUBMITTED) {
                return response()->json(['message' => 'Order can only be confirmed when supplier has submitted'], 400);
            }

            $hasSupplierQty = $order->items->some(fn ($i) => ($i->supplier_qty ?? 0) > 0);
            if (!$hasSupplierQty) {
                return response()->json(['message' => 'Supplier must fill quantities before confirmation'], 400);
            }

            DB::transaction(function () use ($order) {
                app(PurchaseOrderConfirmationService::class)->confirm($order);
                $order->update([
                    'status' => \App\Models\PurchaseOrder::STATUS_CONFIRMED,
                    'token_expires_at' => now(),
                ]);
            });

            event(new PurchaseOrderUpdated($order->fresh()));

            return response()->json(['message' => 'Order confirmed and inventory updated']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Purchase order not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function revert($id)
    {
        try {
            $order = \App\Models\PurchaseOrder::with('items')->findOrFail($id);
            $this->authorizeLocation($order);

            if ($order->status !== \App\Models\PurchaseOrder::STATUS_CONFIRMED) {
                return response()->json(['message' => 'Only confirmed orders can be reverted. Cannot revert once received/completed.'], 400);
            }

            DB::transaction(function () use ($order) {
                app(PurchaseOrderConfirmationService::class)->revert($order);
                $order->update(['status' => \App\Models\PurchaseOrder::STATUS_SUPPLIER_SUBMITTED]);
            });

            event(new PurchaseOrderUpdated($order->fresh()));

            return response()->json(['message' => 'Order reverted successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Purchase order not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function revertItem(Request $request, $id)
    {
        try {
            $order = \App\Models\PurchaseOrder::with('items')->findOrFail($id);
            $this->authorizeLocation($order);

            if ($order->status !== \App\Models\PurchaseOrder::STATUS_CONFIRMED) {
                return response()->json(['message' => 'Only confirmed orders can be reverted. Cannot revert once received/completed.'], 400);
            }

            $validated = $request->validate([
                'purchase_item_id' => 'required|exists:purchase_items,id',
            ]);

            $purchaseItemId = (int) $validated['purchase_item_id'];
            $purchaseItem = $order->items->firstWhere('id', $purchaseItemId);
            if (!$purchaseItem) {
                return response()->json(['message' => 'Item does not belong to this order'], 422);
            }

            $transaction = \App\Models\InventoryTransaction::where('reference_type', 'purchase_order')
                ->where('reference_id', $order->id)
                ->where('notes', 'purchase_item:' . $purchaseItem->id)
                ->whereNull('reverted_at')
                ->first();

            if (!$transaction) {
                return response()->json(['message' => 'Transaction not found or already reverted'], 404);
            }

            $this->inventoryService->revertTransaction($transaction);

            event(new PurchaseOrderUpdated($order->fresh()));

            return response()->json(['message' => 'Item reverted successfully']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Purchase order not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $order = \App\Models\PurchaseOrder::with('items')->findOrFail($id);
            $this->authorizeLocation($order);

            if (!in_array($order->status, [
                \App\Models\PurchaseOrder::STATUS_CREATED,
                \App\Models\PurchaseOrder::STATUS_SENT_TO_SUPPLIER,
            ])) {
                return response()->json(['message' => 'Order cannot be edited in current status'], 400);
            }

            $validated = $request->validate([
                'order_date' => 'sometimes|date',
                'expected_date' => 'nullable|date',
                'notes' => 'nullable|string',
                'items' => 'sometimes|array|min:1',
                'items.*.item_id' => 'required_with:items|exists:items,id',
                'items.*.quantity' => 'required_with:items|numeric|min:0.01',
                'items.*.unit_cost' => 'required_with:items|numeric|min:0',
                'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            ]);

            if (isset($validated['items'])) {
                $order->items()->delete();
                $subtotal = 0;
                $tax = 0;
                foreach ($validated['items'] as $itemData) {
                    $qty = $itemData['quantity'];
                    $unitCost = $itemData['unit_cost'];
                    $itemSubtotal = $qty * $unitCost;
                    $itemTax = ($itemSubtotal * ($itemData['tax_rate'] ?? 0)) / 100;
                    $itemTotal = $itemSubtotal + $itemTax;
                    $subtotal += $itemSubtotal;
                    $tax += $itemTax;
                    $order->items()->create([
                        'item_id' => $itemData['item_id'],
                        'quantity' => $qty,
                        'required_qty' => $qty,
                        'unit_cost' => $unitCost,
                        'tax_rate' => $itemData['tax_rate'] ?? 0,
                        'subtotal' => $itemSubtotal,
                        'tax' => $itemTax,
                        'total' => $itemTotal,
                    ]);
                }
                $order->update(['subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax]);
            }

            $order->update([
                'order_date' => $validated['order_date'] ?? $order->order_date,
                'expected_date' => $validated['expected_date'] ?? $order->expected_date,
                'notes' => $validated['notes'] ?? $order->notes,
            ]);

            event(new PurchaseOrderUpdated($order->fresh()));

            return response()->json([
                'message' => 'Order updated successfully',
                'purchase_order' => $order->fresh()->load('items.item', 'supplier'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Purchase order not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    protected function authorizeLocation(\App\Models\PurchaseOrder $order): void
    {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return;
        }
        if ($user->location_id != $order->location_id) {
            throw new \Exception('You do not have access to this order');
        }
    }

    public function cancel($id)
    {
        try {
            $order = \App\Models\PurchaseOrder::findOrFail($id);
            
            if (in_array($order->status, [\App\Models\PurchaseOrder::STATUS_RECEIVED, \App\Models\PurchaseOrder::STATUS_COMPLETED])) {
                return response()->json(['message' => 'Cannot cancel order that has been received'], 400);
            }

            $order->update(['status' => \App\Models\PurchaseOrder::STATUS_CANCELLED]);

            event(new PurchaseOrderUpdated($order->fresh()));

            return response()->json(['message' => 'Purchase order cancelled successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Purchase order not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel purchase order',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}

