<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Services\ItemQuantitySyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    public function index(Request $request)
    {
        try {
            // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
            $locationId = $this->getLocationId($request);
            
            $params = $this->parseDataTableParams($request);
            list($page, $perPage) = $this->getPaginationParams($request);
            
            $query = \App\Models\Item::with(['category', 'images']);

            // Apply category filter
            if ($request->has('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            // Apply search
            if ($params['search']) {
                $this->applySearch($query, $params['search'], ['name', 'sku', 'barcode']);
            }

            // Apply filters
            $this->applyFilters($query, $request, [
                'category_id' => 'category_id',
                'status' => 'status'
            ]);

            // Apply sorting
            $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

            // Default filter: Only apply if status filter is not provided
            // This allows users to see inactive items when explicitly requested
            if (!$request->has('status') || $request->get('status') === null || $request->get('status') === '') {
                $query->where('status', 'active');
            }

            // Default sort
            if (!$params['sort_by']) {
                $query->orderBy('name');
            }

            $items = $query->paginate($perPage, ['*'], 'page', $page);
            
            // OPTIMIZATION: Batch load quantities to avoid N+1 queries
            $itemsData = collect($items->items());
            if ($locationId) {
                $itemIds = $itemsData->pluck('id')->toArray();
                $quantities = \App\Models\ItemQuantity::whereIn('item_id', $itemIds)
                    ->where('location_id', $locationId)
                    ->whereNull('stock_location_id')
                    ->get()
                    ->keyBy('item_id');

                $itemsData = $itemsData->map(function ($item) use ($quantities) {
                    $quantity = 0;
                    $costPrice = $item->cost_price ?? 0;
                    if ($item->track_quantity) {
                        $itemQuantity = $quantities->get($item->id);
                        if ($itemQuantity) {
                            $quantity = $itemQuantity->quantity;
                            $costPrice = $itemQuantity->cost_price ?? $item->cost_price ?? 0;
                        }
                    }
                    $item->quantity = $quantity;
                    $item->cost_price = $costPrice;
                    return $item;
                });
            } else {
                $itemsData = $itemsData->map(function ($item) {
                    $item->quantity = 0;
                    $item->cost_price = $item->cost_price ?? 0;
                    return $item;
                });
            }
            
            $itemsData = $itemsData->toArray();

            $response = $this->formatDataTableResponse($items);
            $response['data'] = $itemsData;
            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve items',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'sku' => 'required|string|unique:items,sku',
                'barcode' => 'nullable|string|unique:items,barcode',
                'category_id' => 'nullable|exists:item_categories,id',
                'unit' => 'required|string',
                'cost_price' => 'required|numeric|min:0',
                'description' => 'nullable|string',
                'track_quantity' => 'boolean',
                'low_stock_threshold' => 'nullable|integer|min:0',
                'expiry_tracking' => 'boolean',
            ]);

            $item = \App\Models\Item::create($validated);

            if ($item->track_quantity ?? true) {
                app(ItemQuantitySyncService::class)->ensureItemQuantitiesForAllLocations($item);
            }

            // Handle image upload
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('items', 'public');
                $item->images()->create([
                    'image_path' => $path,
                    'is_primary' => true,
                ]);
            }

            return response()->json([
                'message' => 'Item created successfully',
                'item' => $item->load('category', 'images'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create item',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        try {
            $item = \App\Models\Item::with(['category', 'images', 'quantities', 'recipeIngredients.recipe.menuItem'])
                ->findOrFail($id);

            return response()->json($item);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve item',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $item = \App\Models\Item::findOrFail($id);

            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'sku' => 'sometimes|string|unique:items,sku,' . $id,
                'barcode' => 'nullable|string|unique:items,barcode,' . $id,
                'category_id' => 'nullable|exists:item_categories,id',
                'unit' => 'sometimes|string',
                'cost_price' => 'sometimes|numeric|min:0',
                'description' => 'nullable|string',
                'track_quantity' => 'boolean',
                'low_stock_threshold' => 'nullable|integer|min:0',
                'expiry_tracking' => 'boolean',
                'status' => 'sometimes|in:active,inactive',
            ]);

            $item->update($validated);

            return response()->json([
                'message' => 'Item updated successfully',
                'item' => $item->fresh()->load('category', 'images'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update item',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $item = \App\Models\Item::findOrFail($id);
            $item->update(['status' => 'inactive']);

            return response()->json(['message' => 'Item deactivated successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to deactivate item',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function getByBarcode($barcode)
    {
        try {
            $item = \App\Models\Item::with(['category', 'images'])
                ->where('barcode', $barcode)
                ->where('status', 'active')
                ->firstOrFail();

            return response()->json($item);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Item not found with the provided barcode'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve item by barcode',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

