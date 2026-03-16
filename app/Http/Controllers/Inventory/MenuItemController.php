<?php

namespace App\Http\Controllers\Inventory;

use App\Events\MenuCardUpdated;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Services\MenuItemService;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    use HasDataTable;

    public function __construct(private MenuItemService $menuItemService)
    {
        //
    }

    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $params = $this->parseDataTableParams($request);
            list($page, $perPage) = $this->getPaginationParams($request);

            // OPTIMIZATION: Load only needed fields and relationships
            $query = \App\Models\MenuItem::with([
                'category:id,name,slug',
                'locations:id,name',
                'variants:id,menu_item_id,name,price,is_default,status'
            ])
            ->select('id', 'name', 'sku', 'barcode', 'category_id', 'selling_price', 
                     'tax_rate', 'description', 'image', 'status', 'created_at', 'updated_at');

            // Filter by location if user is not super admin
            if (!$user->isSuperAdmin() && $user->location_id) {
                $query->whereHas('locations', function ($q) use ($user) {
                    $q->where('locations.id', $user->location_id);
                });
            }

            // Apply search
            if ($params['search']) {
                $this->applySearch($query, $params['search'], ['name', 'sku', 'barcode']);
            }

            // Apply filters (status handled separately below)
            $this->applyFilters($query, $request, [
                'category_id' => 'category_id'
            ]);

            // Apply sorting
            $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

            // Status filter: show both active and inactive when 'all'/null/'' so users can toggle branch status on any item
            $statusFilter = $request->get('status');
            if (in_array($statusFilter, [null, '', 'all'], true)) {
                // Show all items (active and inactive) - for branch status toggle on menu items stock
                // No status filter applied
            } else {
                // Status filter is provided (active or inactive) - applyFilters handles it
                $query->where('status', $statusFilter);
            }

            // Default sort
            if (!$params['sort_by']) {
                $query->orderBy('name');
            }

            $menuItems = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json($this->formatDataTableResponse($menuItems));
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve menu items',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = auth()->user();
            $this->mergeFormDataArrays($request);
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'sku' => 'required|string|unique:menu_items,sku',
                'barcode' => 'nullable|string|unique:menu_items,barcode',
                'category_id' => 'nullable|exists:item_categories,id',
                'selling_price' => 'required|numeric|min:0',
                'tax_rate' => 'nullable|numeric|min:0|max:100',
                'description' => 'nullable|string',
                'status' => 'sometimes|in:active,inactive',
                'image' => 'nullable|file|image|max:2048',
                'location_ids' => 'nullable|array',
                'location_ids.*' => 'exists:locations,id',
                'variants' => 'nullable|array',
                'variants.*.name' => 'required_with:variants|string|max:255',
                'variants.*.price' => 'required_with:variants|numeric|min:0',
                'variants.*.display_order' => 'nullable|integer|min:0',
                'variants.*.is_default' => 'nullable|boolean',
                'variants.*.status' => 'nullable|in:active,inactive',
            ]);
            $imageFile = $request->hasFile('image') ? $request->file('image') : null;
            unset($validated['image']);

            // If not super admin and no location_ids provided, auto-assign to user's location
            if (!$user->isSuperAdmin() && empty($validated['location_ids']) && $user->location_id) {
                $validated['location_ids'] = [$user->location_id];
            }

            $menuItem = $this->menuItemService->createMenuItem($validated, $imageFile);

            foreach ($menuItem->locations->pluck('id') as $locId) {
                event(new MenuCardUpdated($locId));
            }

            return response()->json([
                'message' => 'Menu item created successfully',
                'menu_item' => $menuItem,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create menu item',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        try {
            // OPTIMIZATION: Load only needed fields
            $menuItem = \App\Models\MenuItem::with([
                'category:id,name,slug,description',
                'variants:id,menu_item_id,name,slug,price,display_order,is_default,status',
                'locations:id,name,code'
            ])
            ->select('id', 'name', 'sku', 'barcode', 'category_id', 'selling_price', 
                     'tax_rate', 'description', 'image', 'status', 'created_at', 'updated_at')
            ->findOrFail($id);

            return response()->json($menuItem);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Menu item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve menu item',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $user = auth()->user();
            $this->mergeFormDataArrays($request);
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'sku' => 'sometimes|string|unique:menu_items,sku,' . $id,
                'barcode' => 'nullable|string|unique:menu_items,barcode,' . $id,
                'category_id' => 'nullable|exists:item_categories,id',
                'selling_price' => 'sometimes|numeric|min:0',
                'tax_rate' => 'nullable|numeric|min:0|max:100',
                'description' => 'nullable|string',
                'status' => 'sometimes|in:active,inactive',
                'image' => 'nullable|file|image|max:2048',
                'remove_image' => 'nullable|boolean',
                'location_ids' => 'nullable|array',
                'location_ids.*' => 'exists:locations,id',
                'variants' => 'nullable|array',
                'variants.*.id' => 'nullable|exists:menu_item_variants,id',
                'variants.*.name' => 'required_with:variants|string|max:255',
                'variants.*.price' => 'required_with:variants|numeric|min:0',
                'variants.*.display_order' => 'nullable|integer|min:0',
                'variants.*.is_default' => 'nullable|boolean',
                'variants.*.status' => 'nullable|in:active,inactive',
            ]);
            $imageFile = $request->hasFile('image') ? $request->file('image') : null;
            $removeImage = filter_var($validated['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
            unset($validated['image'], $validated['remove_image']);

            // If not super admin, restrict location_ids to user's location only
            if (!$user->isSuperAdmin() && isset($validated['location_ids'])) {
                if (!in_array($user->location_id, $validated['location_ids'])) {
                    return response()->json([
                        'message' => 'You can only assign menu items to your own location'
                    ], 403);
                }
            }

            $menuItem = $this->menuItemService->updateMenuItem($id, $validated, $imageFile, $removeImage);

            foreach ($menuItem->locations->pluck('id') as $locId) {
                event(new MenuCardUpdated($locId));
            }

            return response()->json([
                'message' => 'Menu item updated successfully',
                'menu_item' => $menuItem,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Menu item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update menu item',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $menuItem = \App\Models\MenuItem::with('locations')->findOrFail($id);
            $locationIds = $menuItem->locations->pluck('id');
            $menuItem->update(['status' => 'inactive']);

            foreach ($locationIds as $locId) {
                event(new MenuCardUpdated($locId));
            }

            return response()->json(['message' => 'Menu item deactivated successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Menu item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to deactivate menu item',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function getAvailable(Request $request)
    {
        try {
            $locationId = $request->input('location_id', auth()->user()->location_id);
            $menuItems = $this->menuItemService->getAvailableMenuItems($locationId);

            return response()->json($menuItems);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve available menu items',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function search(Request $request)
    {
        try {
            $validated = $request->validate([
                'search' => 'required|string|min:1',
                'category_id' => 'nullable|exists:item_categories,id',
            ]);

            $menuItems = $this->menuItemService->searchMenuItems(
                $validated['search'],
                $validated['category_id'] ?? null
            );

            return response()->json($menuItems);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to search menu items',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getByBarcode($barcode)
    {
        try {
            $menuItem = \App\Models\MenuItem::with(['category', 'recipe', 'variants' => function($q) {
                $q->active()->ordered();
            }])
                ->where('barcode', $barcode)
                ->where('status', 'active')
                ->firstOrFail();

            return response()->json($menuItem);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Menu item not found with the provided barcode'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve menu item by barcode',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getVariants($id)
    {
        try {
            $variants = $this->menuItemService->getVariants($id);
            return response()->json($variants);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve variants',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function storeVariant(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'price' => 'required|numeric|min:0',
                'display_order' => 'nullable|integer|min:0',
                'is_default' => 'nullable|boolean',
                'status' => 'nullable|in:active,inactive',
            ]);

            $menuItem = \App\Models\MenuItem::findOrFail($id);
            $variant = \App\Models\MenuItemVariant::create([
                'menu_item_id' => $menuItem->id,
                'name' => $validated['name'],
                'slug' => \Illuminate\Support\Str::slug($validated['name']),
                'price' => $validated['price'],
                'display_order' => $validated['display_order'] ?? 0,
                'is_default' => $validated['is_default'] ?? false,
                'status' => $validated['status'] ?? 'active',
            ]);

            return response()->json([
                'message' => 'Variant created successfully',
                'variant' => $variant,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create variant',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function updateVariant(Request $request, $id, $variantId)
    {
        try {
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'price' => 'sometimes|numeric|min:0',
                'display_order' => 'nullable|integer|min:0',
                'is_default' => 'nullable|boolean',
                'status' => 'nullable|in:active,inactive',
            ]);

            $variant = \App\Models\MenuItemVariant::where('id', $variantId)
                ->where('menu_item_id', $id)
                ->firstOrFail();

            if (isset($validated['name'])) {
                $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']);
            }

            $variant->update($validated);

            return response()->json([
                'message' => 'Variant updated successfully',
                'variant' => $variant->fresh(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Variant not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update variant',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroyVariant($id, $variantId)
    {
        try {
            $variant = \App\Models\MenuItemVariant::where('id', $variantId)
                ->where('menu_item_id', $id)
                ->firstOrFail();
            
            $variant->delete();

            return response()->json(['message' => 'Variant deleted successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Variant not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete variant',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function calculateCost($id)
    {
        try {
            $menuItem = \App\Models\MenuItem::findOrFail($id);
            $cost = $this->menuItemService->calculateCostFromRecipe($menuItem);

            return response()->json([
                'menu_item_id' => $menuItem->id,
                'menu_item_name' => $menuItem->name,
                'cost' => $cost,
                'selling_price' => $menuItem->selling_price,
                'profit_margin' => $menuItem->selling_price > 0 ? (($menuItem->selling_price - $cost) / $menuItem->selling_price) * 100 : 0,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Menu item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to calculate cost',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function toggleBranchStatus(Request $request, $id)
    {
        try {
            $user = auth()->user();
            $validated = $request->validate([
                'location_id' => 'required|exists:locations,id',
                'is_active' => 'required|boolean',
            ]);

            // If not super admin, ensure they can only toggle their own location
            if (!$user->isSuperAdmin() && $validated['location_id'] != $user->location_id) {
                return response()->json([
                    'message' => 'You can only toggle status for your own location'
                ], 403);
            }

            $this->menuItemService->toggleBranchStatus($id, $validated['location_id'], $validated['is_active']);

            event(new MenuCardUpdated($validated['location_id']));

            // Lightweight response - only id and updated pivot for fast UI update
            $menuItem = \App\Models\MenuItem::with(['locations:id,name'])->findOrFail($id);

            return response()->json([
                'message' => 'Branch status updated successfully',
                'menu_item' => $menuItem,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Menu item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to toggle branch status',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Merge JSON-encoded form fields (location_ids, variants) when sent via FormData.
     */
    protected function mergeFormDataArrays(Request $request): void
    {
        if ($request->has('location_ids') && is_string($request->location_ids)) {
            $decoded = json_decode($request->location_ids, true);
            $request->merge(['location_ids' => is_array($decoded) ? $decoded : []]);
        }
        if ($request->has('variants') && is_string($request->variants)) {
            $decoded = json_decode($request->variants, true);
            $request->merge(['variants' => is_array($decoded) ? $decoded : []]);
        }
        if ($request->has('category_id') && $request->category_id === '') {
            $request->merge(['category_id' => null]);
        }
    }
}
