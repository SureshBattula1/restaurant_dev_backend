<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ItemCategory;
use App\Models\Location;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class MenuCardController extends Controller
{
    /**
     * Get menu card data for a branch (public, no auth).
     * Query params: location_id (required) or branch (location code)
     */
    public function getMenuCard(Request $request)
    {
        $locationId = $request->get('location_id');
        $branchCode = $request->get('branch');

        if ($locationId) {
            $location = Location::find($locationId);
        } elseif ($branchCode) {
            $location = Location::where('code', $branchCode)->where('status', 'active')->first();
        } else {
            return response()->json([
                'message' => 'location_id or branch (code) is required',
            ], 422);
        }

        if (!$location) {
            return response()->json([
                'message' => 'Branch not found',
            ], 404);
        }

        $categories = ItemCategory::with([
            'menuItems' => function ($q) use ($location) {
                $q->select('menu_items.id', 'menu_items.name', 'menu_items.description', 'menu_items.selling_price', 'menu_items.image', 'menu_items.category_id', 'menu_items.status')
                    ->where('menu_items.status', 'active')
                    ->whereHas('locations', function ($locQ) use ($location) {
                        $locQ->where('locations.id', $location->id)
                            ->where('menu_item_locations.is_active', true);
                    })
                    ->orderBy('menu_items.name');
            },
            'menuItems.variants' => function ($q) {
                $q->where('status', 'active')->orderBy('display_order')->orderBy('name');
            },
        ])
            ->whereHas('menuItems', function ($q) use ($location) {
                $q->where('menu_items.status', 'active')
                    ->whereHas('locations', function ($locQ) use ($location) {
                        $locQ->where('locations.id', $location->id)
                            ->where('menu_item_locations.is_active', true);
                    });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'sort_order']);

        $categoriesData = $categories->map(function ($cat) {
            $items = $cat->menuItems->map(function ($item) {
                $price = $item->selling_price;
                if ($item->variants->isNotEmpty()) {
                    $default = $item->variants->where('is_default', true)->first() ?? $item->variants->first();
                    $price = $default ? $default->price : $item->selling_price;
                }
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'selling_price' => (float) $item->selling_price,
                    'display_price' => $price,
                    'image_url' => $item->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) : null,
                    'variants' => $item->variants->map(fn ($v) => [
                        'id' => $v->id,
                        'name' => $v->name,
                        'price' => (float) $v->price,
                        'is_default' => (bool) $v->is_default,
                    ]),
                ];
            });
            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'description' => $cat->description,
                'items' => $items,
            ];
        });

        return response()->json([
            'location' => [
                'id' => $location->id,
                'name' => $location->name,
                'code' => $location->code,
            ],
            'categories' => $categoriesData,
        ]);
    }

    /**
     * Get branches that have menu items (public, no auth).
     */
    public function getBranches()
    {
        $locationIds = \DB::table('menu_item_locations')
            ->join('menu_items', 'menu_items.id', '=', 'menu_item_locations.menu_item_id')
            ->where('menu_items.status', 'active')
            ->where('menu_item_locations.is_active', true)
            ->distinct()
            ->pluck('menu_item_locations.location_id');

        $locations = Location::whereIn('id', $locationIds)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return response()->json($locations);
    }
}
