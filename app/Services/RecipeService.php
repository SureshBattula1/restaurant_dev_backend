<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\Item;

class RecipeService
{
    public function createRecipe(array $data)
    {
        $recipe = Recipe::create([
            'item_id' => $data['item_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'yield_quantity' => $data['yield_quantity'],
            'unit' => $data['unit'],
            'preparation_time' => $data['preparation_time'] ?? null,
            'cooking_time' => $data['cooking_time'] ?? null,
            'status' => 'active',
        ]);

        foreach ($data['ingredients'] as $ingredient) {
            $recipe->ingredients()->create($ingredient);
        }

        return $recipe->load('ingredients.ingredient');
    }

    public function calculateRecipeCost($recipeId)
    {
        $recipe = Recipe::with('ingredients.ingredient')->findOrFail($recipeId);
        
        $totalCost = 0;
        foreach ($recipe->ingredients as $ingredient) {
            $ingredientCost = $ingredient->ingredient->cost_price ?? 0;
            $totalCost += ($ingredientCost * $ingredient->quantity);
        }

        return [
            'recipe_id' => $recipeId,
            'recipe_name' => $recipe->name,
            'yield_quantity' => $recipe->yield_quantity,
            'total_cost' => $totalCost,
            'cost_per_unit' => $totalCost / $recipe->yield_quantity,
        ];
    }

    public function getRequiredIngredients($recipeId, $quantity)
    {
        $recipe = Recipe::with('ingredients.ingredient')->findOrFail($recipeId);
        
        $required = [];
        foreach ($recipe->ingredients as $ingredient) {
            $requiredQuantity = ($ingredient->quantity / $recipe->yield_quantity) * $quantity;
            $required[] = [
                'ingredient_id' => $ingredient->ingredient_item_id,
                'ingredient_name' => $ingredient->ingredient->name,
                'required_quantity' => $requiredQuantity,
                'unit' => $ingredient->unit,
            ];
        }

        return $required;
    }
}




