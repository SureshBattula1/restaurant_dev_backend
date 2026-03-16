<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\POSService;
use Illuminate\Http\Request;

class POSController extends Controller
{
    public function __construct(private POSService $posService) {}

    public function createSale(Request $request)
    {
        try {
            $user = auth()->user();
            
            $validated = $request->validate([
                'customer_id' => 'nullable|exists:customers,id',
                'employee_id' => 'nullable|exists:employees,id',
                'table_number' => 'nullable|string',
                'items' => 'required|array|min:1',
                'items.*.menu_item_id' => 'required|exists:menu_items,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.unit_price' => 'nullable|numeric|min:0',
                'items.*.discount_amount' => 'nullable|numeric|min:0',
                'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
                'discount_amount' => 'nullable|numeric|min:0',
                'discount_type' => 'nullable|in:percentage,fixed',
                'notes' => 'nullable|string',
                'location_id' => 'nullable|exists:locations,id', // Allow super admin to specify location
            ]);

            // Super admin can specify location_id, admin uses their own location
            if ($user->isSuperAdmin() && $request->has('location_id') && $request->location_id) {
                $validated['location_id'] = $request->location_id;
            } else {
                // For non-super admin or if location_id not provided, use user's location
                if (!$user->location_id) {
                    return response()->json([
                        'message' => 'Location is required. Please ensure your account is assigned to a location.',
                        'error' => 'Missing location_id'
                    ], 400);
                }
                $validated['location_id'] = $user->location_id;
            }
            
            $validated['created_by'] = auth()->id();

            $sale = $this->posService->createSale($validated);

            return response()->json([
                'message' => 'Sale created successfully',
                'sale' => $sale->load('items.menuItem', 'customer', 'employee'),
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

    public function getMenuItems(Request $request)
    {
        try {
            $user = auth()->user();
            
            // Super admin can filter by location_id, admin uses their own location
            if ($user->isSuperAdmin() && $request->has('location_id') && $request->get('location_id')) {
                $locationId = (int) $request->get('location_id');
            } else {
                $locationId = $user->location_id ? (int) $user->location_id : null;
            }
            
            // Get pagination parameters
            $page = (int) $request->get('page', 1);
            $perPage = (int) $request->get('per_page', 20);
            $categoryId = $request->has('category_id') ? (int) $request->get('category_id') : null;
            $search = $request->get('search', '');
            
            $service = app(\App\Services\MenuItemService::class);
            // Include inactive items so they're visible but not selectable (add-to-cart blocked)
            $result = $service->getAvailableMenuItemsPaginated(
                $locationId,
                $page,
                $perPage,
                $categoryId,
                $search,
                true
            );

            // Format response with pagination metadata
            $items = collect($result['data'])->map(function ($item) use ($locationId) {
                // Ensure variants and locations are loaded
                if (!$item->relationLoaded('variants')) {
                    $item->load('variants');
                }
                if (!$item->relationLoaded('locations') && $locationId) {
                    $item->load(['locations' => function($q) use ($locationId) {
                        $q->where('locations.id', $locationId);
                    }]);
                }
                
                // Check if item is active in current location
                $isActiveInLocation = true;
                if ($locationId && $item->relationLoaded('locations')) {
                    $locationPivot = $item->locations->firstWhere('id', $locationId);
                    $isActiveInLocation = $locationPivot ? (bool) $locationPivot->pivot->is_active : false;
                }
                
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'barcode' => $item->barcode,
                    'selling_price' => (float) $item->selling_price,
                    'tax_rate' => (float) $item->tax_rate,
                    'is_active_in_location' => $isActiveInLocation,
                    'category' => $item->category ? [
                        'id' => $item->category->id,
                        'name' => $item->category->name,
                        'slug' => $item->category->slug
                    ] : null,
                    'variants' => $item->variants && $item->variants->isNotEmpty() ? $item->variants->map(function ($variant) {
                        return [
                            'id' => $variant->id,
                            'menu_item_id' => $variant->menu_item_id,
                            'name' => $variant->name,
                            'slug' => $variant->slug,
                            'price' => (float) $variant->price,
                            'display_order' => $variant->display_order,
                            'is_default' => (bool) $variant->is_default,
                            'status' => $variant->status
                        ];
                    })->values()->toArray() : []
                ];
            })->values()->toArray();
            
            $response = [
                'data' => $items,
                'pagination' => [
                    'current_page' => $result['current_page'],
                    'per_page' => $result['per_page'],
                    'total' => $result['total'],
                    'last_page' => $result['last_page'],
                    'from' => $result['from'],
                    'to' => $result['to']
                ]
            ];
            
            return response()->json($response);
        } catch (\Exception $e) {
            \Log::error('Error loading menu items: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'location_id' => $locationId ?? 'null'
            ]);
            return response()->json([
                'message' => 'Failed to retrieve menu items',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function searchMenuItems(Request $request)
    {
        try {
            $user = auth()->user();
            $query = $request->get('q');
            $categoryId = $request->get('category_id');
            
            // Super admin can filter by location_id, admin uses their own location
            if ($user->isSuperAdmin() && $request->has('location_id') && $request->get('location_id')) {
                $locationId = (int) $request->get('location_id');
            } else {
                $locationId = $user->location_id ? (int) $user->location_id : null;
            }
            
            $service = app(\App\Services\MenuItemService::class);
            $menuItems = $service->searchMenuItems($query, $categoryId, $locationId);

            // Format response to include variants
            $response = $menuItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'barcode' => $item->barcode,
                    'selling_price' => $item->selling_price,
                    'tax_rate' => $item->tax_rate,
                    'category' => $item->category ? [
                        'id' => $item->category->id,
                        'name' => $item->category->name,
                        'slug' => $item->category->slug
                    ] : null,
                    'variants' => $item->variants ? $item->variants->map(function ($variant) {
                        return [
                            'id' => $variant->id,
                            'menu_item_id' => $variant->menu_item_id,
                            'name' => $variant->name,
                            'slug' => $variant->slug,
                            'price' => (float) $variant->price,
                            'display_order' => $variant->display_order,
                            'is_default' => (bool) $variant->is_default,
                            'status' => $variant->status
                        ];
                    })->values()->toArray() : []
                ];
            })->values();

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to search menu items',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

