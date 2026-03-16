<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Services\POSService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    use LocationFilterTrait;
    public function __construct(
        private POSService $posService,
        private PaymentService $paymentService
    ) {}

    public function store(Request $request)
    {
        try {
            $user = auth()->user();
            
            $validated = $request->validate([
                'customer_id' => 'nullable|exists:customers,id',
                'employee_id' => 'nullable|exists:employees,id',
                'table_number' => 'nullable|string',
                'location_id' => 'nullable|exists:locations,id',
                'items' => 'required|array|min:1',
                'items.*.menu_item_id' => 'required|exists:menu_items,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.unit_price' => 'nullable|numeric|min:0',
                'items.*.discount_amount' => 'nullable|numeric|min:0',
                'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
                'discount_amount' => 'nullable|numeric|min:0',
                'discount_type' => 'nullable|in:percentage,fixed',
                'notes' => 'nullable|string',
            ]);

            // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
            $locationId = $this->getLocationId($request);
            if (!$locationId) {
                return response()->json([
                    'message' => 'Location is required. Please ensure your account is assigned to a location.',
                    'error' => 'Missing location_id'
                ], 400);
            }
            $validated['location_id'] = $locationId;
            
            $validated['created_by'] = auth()->id();

            $sale = $this->posService->createSale($validated);

            // OPTIMIZATION: Load only needed fields
            $sale->load([
                'items:id,sale_id,menu_item_id,quantity,unit_price,subtotal',
                'items.menuItem:id,name,sku',
                'customer:id',
                'employee:id'
            ]);

            return response()->json([
                'message' => 'Sale created successfully',
                'sale' => $sale,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create sale',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function complete(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'payments' => 'required|array|min:1',
                'payments.*.method' => 'required|in:cash,card,upi,razorpay,stripe',
                'payments.*.amount' => 'required|numeric|min:0.01',
                'payments.*.reference_number' => 'nullable|string',
            ]);

            $sale = $this->posService->completeSale($id, $validated);

            return response()->json([
                'message' => 'Sale completed successfully',
                'sale' => $sale,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to complete sale',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $locationId = $this->getLocationId($request);
            
            // Get pagination parameters
            $page = max(1, (int) $request->get('page', 1));
            $perPage = min(100, max(1, (int) $request->get('per_page', 20)));
            
            // Use optimized query with indexes
            $query = \App\Models\Sale::with([
                'items.menuItem:id,name,sku',
                'customer:id',
                'customer.person:id,first_name,last_name',
                'employee:id',
                'employee.person:id,first_name,last_name',
                'payments:id,sale_id,payment_method,amount,status'
            ]);
            
            if ($locationId) {
                $query->where('location_id', $locationId);
            }

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('date_from')) {
                $query->whereDate('sale_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->whereDate('sale_date', '<=', $request->date_to);
            }

            // If limit is specified, fetch recent sales directly (no cache)
            if ($request->has('limit') && !$request->has('page')) {
                $limit = (int) $request->get('limit', 10);
                $sales = $query->orderBy('sale_date', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
                
                return response()->json([
                    'data' => $sales,
                    'total' => $sales->count()
                ]);
            }

            $sales = $query->orderBy('sale_date', 'desc')->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'data' => $sales->items(),
                'pagination' => [
                    'current_page' => $sales->currentPage(),
                    'per_page' => $sales->perPage(),
                    'total' => $sales->total(),
                    'last_page' => $sales->lastPage(),
                    'from' => $sales->firstItem(),
                    'to' => $sales->lastItem()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve sales',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $sale = \App\Models\Sale::with([
                'items.menuItem:id,name,sku,selling_price',
                'payments:id,sale_id,payment_method,amount,status,reference_number',
                'customer:id',
                'customer.person:id,first_name,last_name',
                'employee:id',
                'employee.person:id,first_name,last_name',
                'location:id,name,address,phone,email,settings'
            ])->findOrFail($id);

            return response()->json($sale);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Sale not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve sale',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function suspend(Request $request)
    {
        try {
            $validated = $request->validate([
                'customer_id' => 'nullable|exists:customers,id',
                'employee_id' => 'nullable|exists:employees,id',
                'table_number' => 'nullable|string',
                'items' => 'required|array|min:1',
                'items.*.menu_item_id' => 'required|exists:menu_items,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.unit_price' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string',
            ]);

            $suspendedSale = $this->posService->suspendSale($validated);

            return response()->json([
                'message' => 'Sale suspended successfully',
                'sale' => $suspendedSale,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to suspend sale',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function getSuspended(Request $request)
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
            
            // Get pagination parameters
            $page = max(1, (int) $request->get('page', 1));
            $perPage = min(100, max(1, (int) $request->get('per_page', 20)));
            
            $query = \App\Models\SaleSuspended::with(['items.menuItem:id,name', 'customer', 'employee']);
            
            if ($locationId) {
                $query->where('location_id', $locationId);
            }
            
            $suspended = $query->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'data' => $suspended->items(),
                'pagination' => [
                    'current_page' => $suspended->currentPage(),
                    'per_page' => $suspended->perPage(),
                    'total' => $suspended->total(),
                    'last_page' => $suspended->lastPage(),
                    'from' => $suspended->firstItem(),
                    'to' => $suspended->lastItem()
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading suspended sales: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Failed to retrieve suspended sales',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function resume($id)
    {
        try {
            $suspended = \App\Models\SaleSuspended::with('items')->findOrFail($id);
            
            $saleData = [
                'location_id' => $suspended->location_id,
                'customer_id' => $suspended->customer_id,
                'employee_id' => $suspended->employee_id,
                'table_number' => $suspended->table_number,
                'items' => $suspended->items->map(function ($item) {
                    return [
                        'menu_item_id' => $item->item_id,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'discount_amount' => $item->discount_amount,
                        'tax_rate' => $item->tax_rate,
                    ];
                })->toArray(),
                'notes' => $suspended->notes,
            ];

            $sale = $this->posService->createSale($saleData);
            $suspended->delete();

            return response()->json([
                'message' => 'Sale resumed successfully',
                'sale' => $sale,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Suspended sale not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to resume sale',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'customer_id' => 'nullable|exists:customers,id',
                'employee_id' => 'nullable|exists:employees,id',
                'table_number' => 'nullable|string',
                'items' => 'sometimes|array|min:1',
                'items.*.menu_item_id' => 'required_with:items|exists:menu_items,id',
                'items.*.quantity' => 'required_with:items|numeric|min:0.01',
                'items.*.unit_price' => 'nullable|numeric|min:0',
                'items.*.discount_amount' => 'nullable|numeric|min:0',
                'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
                'discount_amount' => 'nullable|numeric|min:0',
                'discount_type' => 'nullable|in:percentage,fixed',
                'notes' => 'nullable|string',
            ]);

            $sale = $this->posService->updateSale($id, $validated);

            return response()->json([
                'message' => 'Sale updated successfully',
                'sale' => $sale,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update sale',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function cancel(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'reason' => 'nullable|string|max:500',
            ]);

            $sale = $this->posService->cancelSale($id, $validated['reason'] ?? null);

            return response()->json([
                'message' => 'Sale cancelled successfully',
                'sale' => $sale,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel sale',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function printReceipt($id)
    {
        try {
            $sale = \App\Models\Sale::with([
                'items.menuItem:id,name',
                'payments:id,sale_id,payment_method,amount,status',
                'customer.person:id,first_name,last_name',
                'employee.person:id,first_name,last_name',
                'location:id,name,address,phone,email,settings'
            ])->findOrFail($id);

            $location = $sale->location ?? ($sale->location_id ? \App\Models\Location::find($sale->location_id) : null);

            // Return HTML receipt for printing
            return view('pos.receipt', [
                'sale' => $sale,
                'location' => $location,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Sale not found');
        } catch (\Exception $e) {
            \Log::error('Receipt generation error: ' . $e->getMessage());
            abort(500, 'Failed to generate receipt: ' . $e->getMessage());
        }
    }

    public function refund(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'refund_amount' => 'required|numeric|min:0.01',
                'reason' => 'nullable|string',
            ]);

            $sale = \App\Models\Sale::with('payments')->findOrFail($id);
            
            if ($sale->status === 'refunded') {
                return response()->json(['message' => 'Sale is already refunded'], 400);
            }
            
            if ($sale->status !== 'completed') {
                return response()->json([
                    'message' => 'Can only refund completed sales. Current status: ' . $sale->status
                ], 400);
            }
            
            $totalPaid = $sale->payments()
                ->where('status', 'completed')
                ->where('payment_method', '!=', 'refund')
                ->sum('amount');
            
            if ($validated['refund_amount'] > $totalPaid) {
                return response()->json([
                    'message' => "Refund amount ({$validated['refund_amount']}) exceeds total paid amount ({$totalPaid})"
                ], 400);
            }

            DB::transaction(function () use ($sale, $validated) {
                $sale->update(['status' => 'refunded']);

                $sale->payments()->create([
                    'payment_method' => 'refund',
                    'amount' => -$validated['refund_amount'],
                    'reference_number' => 'REFUND-' . $sale->id . '-' . time(),
                    'status' => 'completed',
                    'processed_at' => now(),
                    'notes' => $validated['reason'] ?? 'Refund processed',
                ]);
            });

            return response()->json([
                'message' => 'Sale refunded successfully',
                'sale' => $sale->fresh(['payments']),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Sale not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process refund',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Generate a signed URL for the receipt (for use in frontend)
     */
    public function getReceiptUrl($id)
    {
        try {
            $sale = \App\Models\Sale::findOrFail($id);
            $url = route('pos.sales.receipt', ['id' => $id]);
            return response()->json(['url' => $url]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Sale not found'], 404);
        }
    }
}
