<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\Recipe;
use App\Models\ItemQuantity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MenuItemService
{
    public function createMenuItem(array $data, ?UploadedFile $imageFile = null): MenuItem
    {
        return DB::transaction(function () use ($data, $imageFile) {
            // Extract variants and location_ids if present
            $variants = $data['variants'] ?? [];
            $locationIds = $data['location_ids'] ?? [];
            unset($data['variants'], $data['location_ids'], $data['recipe_id'], $data['image']);
            
            // Handle image upload if provided
            if ($imageFile) {
                $data['image'] = $imageFile->store('menu_items', 'public');
            }
            
            $menuItem = MenuItem::create($data);
            
            // Sync branch locations
            if (!empty($locationIds)) {
                $this->syncBranchLocations($menuItem, $locationIds);
            }
            
            // Create variants if provided
            if (!empty($variants)) {
                $this->syncVariants($menuItem, $variants);
            }
            
            return $menuItem->load('category', 'recipe', 'variants', 'locations');
        });
    }

    public function updateMenuItem(int $id, array $data, ?UploadedFile $imageFile = null, bool $removeImage = false): MenuItem
    {
        $menuItem = MenuItem::findOrFail($id);
        
        return DB::transaction(function () use ($menuItem, $data, $imageFile, $removeImage) {
            // Extract variants and location_ids if present
            $variants = $data['variants'] ?? null;
            $locationIds = $data['location_ids'] ?? null;
            unset($data['variants'], $data['location_ids'], $data['recipe_id'], $data['image']);
            
            // Handle image: upload new, remove existing, or preserve
            if ($imageFile) {
                if ($menuItem->image) {
                    Storage::disk('public')->delete($menuItem->image);
                }
                $data['image'] = $imageFile->store('menu_items', 'public');
            } elseif ($removeImage) {
                if ($menuItem->image) {
                    Storage::disk('public')->delete($menuItem->image);
                }
                $data['image'] = null;
            }
            
            $menuItem->update($data);
            
            // Sync branch locations if provided
            if ($locationIds !== null) {
                $this->syncBranchLocations($menuItem, $locationIds);
            }
            
            // Sync variants if provided
            if ($variants !== null) {
                $this->syncVariants($menuItem, $variants);
            }
            
            return $menuItem->fresh()->load(['category:id,name,slug', 'variants:id,menu_item_id,name,price,is_default,status', 'locations:id,name']);
        });
    }

    public function getAvailableMenuItems(int $locationId = null, int $limit = null): \Illuminate\Database\Eloquent\Collection
    {
        // OPTIMIZATION: Only load essential columns and relations for POS
        // Don't load recipe details initially - only check availability
        $query = MenuItem::with([
            'category:id,name,slug',
            'recipe.ingredients.ingredient:id,name,track_quantity',
            'variants' => function($q) {
                $q->active()->ordered();
            }
        ])
            ->select('id', 'name', 'sku', 'barcode', 'category_id', 'selling_price', 'tax_rate', 'status')
            ->where('status', 'active');
        
        // Filter by branch assignment and active status
        if ($locationId) {
            $query->whereHas('locations', function ($q) use ($locationId) {
                $q->where('locations.id', $locationId)
                  ->where('menu_item_locations.is_active', true);
            });
        }
        
        if ($limit) {
            $query->limit($limit);
        }

        // OPTIMIZATION: Get items first
        $menuItems = $query->get();

        // OPTIMIZATION: Only check availability if location is specified and items have recipes
        // For POS, we can skip availability check initially for faster loading
        // Availability will be checked when actually adding to cart
        if ($locationId) {
            // Only check availability for items with recipes (recipe has menu_item_id)
            $itemsWithRecipes = $menuItems->filter(fn($item) => $item->relationLoaded('recipe') && $item->recipe);
            
            if ($itemsWithRecipes->isNotEmpty()) {
                // Recipes are already loaded via eager loading
                
                // Batch load quantities from recipes
                $allIngredientItemIds = $itemsWithRecipes->flatMap(function ($item) {
                    if (!$item->recipe || !$item->recipe->ingredients) return [];
                    return $item->recipe->ingredients->pluck('ingredient_item_id')->filter()->toArray();
                })->unique()->values()->toArray();

                $itemQuantities = collect();
                if (!empty($allIngredientItemIds)) {
                    $itemQuantities = ItemQuantity::whereIn('item_id', $allIngredientItemIds)
                        ->where('location_id', $locationId)
                        ->get()
                        ->groupBy('item_id');
                }

                // Filter out unavailable items
                return $menuItems->filter(function ($menuItem) use ($locationId, $itemQuantities) {
                    if (!$menuItem->recipe) {
                        return true; // Items without recipes are always available
                    }
                    return $this->isMenuItemAvailable($menuItem, $locationId, $itemQuantities);
                });
            }
        }

        // If no location or no recipes, return all active items
        return $menuItems;
    }

    public function getAvailableMenuItemsPaginated(int $locationId = null, int $page = 1, int $perPage = 20, int $categoryId = null, string $search = '', bool $includeInactive = false): array
    {
        // OPTIMIZATION: Only load essential columns and relations for POS
        $query = MenuItem::with([
            'category:id,name,slug',
            'recipe.ingredients.ingredient:id,name,track_quantity',
            'variants' => function($q) {
                $q->active()->ordered();
            },
            'locations' => function($q) use ($locationId) {
                if ($locationId) {
                    $q->where('locations.id', $locationId);
                }
            }
        ])
            ->select('id', 'name', 'sku', 'barcode', 'category_id', 'selling_price', 'tax_rate', 'status')
            ->where('status', 'active');

        // Filter by branch assignment
        if ($locationId) {
            if ($includeInactive) {
                // Include all assigned items (active and inactive in branch)
                $query->whereHas('locations', function ($q) use ($locationId) {
                    $q->where('locations.id', $locationId);
                });
            } else {
                // Only active items in branch
                $query->whereHas('locations', function ($q) use ($locationId) {
                    $q->where('locations.id', $locationId)
                      ->where('menu_item_locations.is_active', true);
                });
            }
        }

        // Apply category filter
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        // Apply search filter
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // Order by name
        $query->orderBy('name');

        // Get paginated results
        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => $paginated->items(),
            'current_page' => $paginated->currentPage(),
            'per_page' => $paginated->perPage(),
            'total' => $paginated->total(),
            'last_page' => $paginated->lastPage(),
            'from' => $paginated->firstItem(),
            'to' => $paginated->lastItem()
        ];
    }

    public function isMenuItemAvailable(MenuItem $menuItem, int $locationId = null, $itemQuantities = null): bool
    {
        if ($menuItem->status !== 'active') {
            return false;
        }

        if (!$menuItem->recipe) {
            return true; // Menu item without recipe is always available
        }

        // OPTIMIZATION: Recipe is already loaded via eager loading, no need to query again
        $recipe = $menuItem->recipe;
        
        if (!$recipe || !$recipe->ingredients || $recipe->ingredients->isEmpty()) {
            return true;
        }

        // If itemQuantities not provided, load them (for backward compatibility)
        if ($itemQuantities === null) {
            $ingredientItemIds = $recipe->ingredients->pluck('ingredient_item_id')->filter()->unique()->toArray();
            
            if (empty($ingredientItemIds)) {
                return true;
            }

            $itemQuantities = ItemQuantity::whereIn('item_id', $ingredientItemIds)
                ->when($locationId, function ($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                })
                ->get()
                ->groupBy('item_id');
        }

        foreach ($recipe->ingredients as $ingredient) {
            $item = $ingredient->ingredient;
            
            if (!$item || !$item->track_quantity) {
                continue;
            }

            // Get current stock from pre-loaded quantities
            $currentStock = 0;
            if ($locationId) {
                $itemQuantity = $itemQuantities->get($item->id)?->first();
                $currentStock = $itemQuantity ? $itemQuantity->quantity : 0;
            } else {
                // If no location specified, sum all locations
                $itemQuantityGroup = $itemQuantities->get($item->id);
                $currentStock = $itemQuantityGroup ? $itemQuantityGroup->sum('quantity') : 0;
            }

            // Calculate required quantity for one serving (based on recipe yield)
            $requiredForOneServing = $recipe->yield_quantity > 0 
                ? ($ingredient->quantity / $recipe->yield_quantity)
                : $ingredient->quantity;

            // Check if we have enough stock for at least one serving
            if ($currentStock < $requiredForOneServing) {
                return false;
            }
        }

        return true;
    }

    public function calculateCostFromRecipe(MenuItem $menuItem): float
    {
        if (!$menuItem->recipe) {
            return 0;
        }

        $recipe = $menuItem->recipe()->with('ingredients.ingredient')->first();
        
        if (!$recipe) {
            return 0;
        }

        $totalCost = 0;

        foreach ($recipe->ingredients as $ingredient) {
            $item = $ingredient->ingredient;
            
            if (!$item) {
                continue;
            }

            // Calculate cost per unit of recipe yield
            $ingredientCost = ($ingredient->quantity / $recipe->yield_quantity) * ($item->cost_price ?? 0);
            $totalCost += $ingredientCost;
        }

        return round($totalCost, 2);
    }

    public function searchMenuItems(string $search, int $categoryId = null, int $locationId = null): \Illuminate\Database\Eloquent\Collection
    {
        // OPTIMIZATION: Use indexes and only select needed columns
        $query = MenuItem::with([
            'category:id,name,slug',
            'variants' => function($q) {
                $q->active()->ordered();
            }
        ])
            ->select('id', 'name', 'sku', 'barcode', 'category_id', 'selling_price', 'tax_rate', 'status')
            ->where('status', 'active')
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            })
            ->limit(50); // Limit results for performance

        // Filter by branch assignment and active status
        if ($locationId) {
            $query->whereHas('locations', function ($q) use ($locationId) {
                $q->where('locations.id', $locationId)
                  ->where('menu_item_locations.is_active', true);
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        return $query->get();
    }

    public function getVariants(int $menuItemId): \Illuminate\Database\Eloquent\Collection
    {
        return MenuItemVariant::where('menu_item_id', $menuItemId)
            ->active()
            ->ordered()
            ->get();
    }

    protected function syncVariants(MenuItem $menuItem, array $variants): void
    {
        $existingVariantIds = [];
        
        foreach ($variants as $variantData) {
            if (isset($variantData['id']) && $variantData['id']) {
                // Update existing variant
                $variant = MenuItemVariant::where('id', $variantData['id'])
                    ->where('menu_item_id', $menuItem->id)
                    ->first();
                
                if ($variant) {
                    $variant->update([
                        'name' => $variantData['name'],
                        'slug' => \Illuminate\Support\Str::slug($variantData['name']),
                        'price' => $variantData['price'],
                        'display_order' => $variantData['display_order'] ?? 0,
                        'is_default' => $variantData['is_default'] ?? false,
                        'status' => $variantData['status'] ?? 'active',
                    ]);
                    $existingVariantIds[] = $variant->id;
                }
            } else {
                // Create new variant
                $variant = MenuItemVariant::create([
                    'menu_item_id' => $menuItem->id,
                    'name' => $variantData['name'],
                    'slug' => \Illuminate\Support\Str::slug($variantData['name']),
                    'price' => $variantData['price'],
                    'display_order' => $variantData['display_order'] ?? 0,
                    'is_default' => $variantData['is_default'] ?? false,
                    'status' => $variantData['status'] ?? 'active',
                ]);
                $existingVariantIds[] = $variant->id;
            }
        }
        
        // Delete variants that were not in the update list
        MenuItemVariant::where('menu_item_id', $menuItem->id)
            ->whereNotIn('id', $existingVariantIds)
            ->delete();
    }

    protected function syncBranchLocations(MenuItem $menuItem, array $locationIds): void
    {
        // Sync locations with is_active = true by default
        $syncData = [];
        foreach ($locationIds as $locationId) {
            $syncData[$locationId] = ['is_active' => true];
        }
        $menuItem->locations()->sync($syncData);
    }

    public function toggleBranchStatus(int $menuItemId, int $locationId, bool $isActive): bool
    {
        $menuItem = MenuItem::findOrFail($menuItemId);
        
        // Check if menu item is assigned to this location
        if (!$menuItem->isAssignedToLocation($locationId)) {
            throw new \Exception("Menu item is not assigned to this location");
        }

        // Update the pivot table
        $menuItem->locations()->updateExistingPivot($locationId, [
            'is_active' => $isActive
        ]);

        return true;
    }

    public function getMenuItemsForLocation(int $locationId, bool $includeInactive = false): \Illuminate\Database\Eloquent\Collection
    {
        $query = MenuItem::with(['category', 'variants', 'locations'])
            ->whereHas('locations', function ($q) use ($locationId, $includeInactive) {
                $q->where('locations.id', $locationId);
                if (!$includeInactive) {
                    $q->where('menu_item_locations.is_active', true);
                }
            });

        return $query->get();
    }
}


