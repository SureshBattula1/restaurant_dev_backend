<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Get pagination parameters
            $page = max(1, (int) $request->get('page', 1));
            $perPage = min(100, max(1, (int) $request->get('per_page', 20)));
            
            $query = \App\Models\Recipe::with(['item', 'ingredients.ingredient'])
                ->where('status', 'active');
            
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }
            
            $recipes = $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'data' => $recipes->items(),
                'pagination' => [
                    'current_page' => $recipes->currentPage(),
                    'per_page' => $recipes->perPage(),
                    'total' => $recipes->total(),
                    'last_page' => $recipes->lastPage(),
                    'from' => $recipes->firstItem(),
                    'to' => $recipes->lastItem()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve recipes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'item_id' => 'required|exists:items,id',
                'name' => 'required|string',
                'description' => 'nullable|string',
                'yield_quantity' => 'required|numeric|min:0.01',
                'unit' => 'required|string',
                'preparation_time' => 'nullable|integer|min:0',
                'cooking_time' => 'nullable|integer|min:0',
                'ingredients' => 'required|array|min:1',
                'ingredients.*.ingredient_item_id' => 'required|exists:items,id',
                'ingredients.*.quantity' => 'required|numeric|min:0.01',
                'ingredients.*.unit' => 'required|string',
                'ingredients.*.notes' => 'nullable|string',
            ]);

            $recipe = \App\Models\Recipe::create([
                'item_id' => $validated['item_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'yield_quantity' => $validated['yield_quantity'],
                'unit' => $validated['unit'],
                'preparation_time' => $validated['preparation_time'] ?? null,
                'cooking_time' => $validated['cooking_time'] ?? null,
                'status' => 'active',
            ]);

            foreach ($validated['ingredients'] as $ingredient) {
                $recipe->ingredients()->create($ingredient);
            }

            return response()->json([
                'message' => 'Recipe created successfully',
                'recipe' => $recipe->load('ingredients.ingredient'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create recipe',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        try {
            $recipe = \App\Models\Recipe::with(['item', 'ingredients.ingredient'])
                ->findOrFail($id);

            return response()->json($recipe);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Recipe not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve recipe',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $recipe = \App\Models\Recipe::findOrFail($id);

            $validated = $request->validate([
                'name' => 'sometimes|string',
                'description' => 'nullable|string',
                'yield_quantity' => 'sometimes|numeric|min:0.01',
                'unit' => 'sometimes|string',
                'preparation_time' => 'nullable|integer|min:0',
                'cooking_time' => 'nullable|integer|min:0',
                'status' => 'sometimes|in:active,inactive',
            ]);

            $recipe->update($validated);

            if ($request->has('ingredients')) {
                $recipe->ingredients()->delete();
                foreach ($request->ingredients as $ingredient) {
                    $recipe->ingredients()->create($ingredient);
                }
            }

            return response()->json([
                'message' => 'Recipe updated successfully',
                'recipe' => $recipe->fresh()->load('ingredients.ingredient'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Recipe not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update recipe',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $recipe = \App\Models\Recipe::findOrFail($id);
            $recipe->update(['status' => 'inactive']);

            return response()->json(['message' => 'Recipe deactivated successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Recipe not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to deactivate recipe',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
