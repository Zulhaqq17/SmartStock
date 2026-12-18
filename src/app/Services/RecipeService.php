<?php

namespace App\Services;

use App\Models\Recipe;
use Illuminate\Support\Facades\DB;

class RecipeService
{
    /** Create or update a recipe together with its ingredient list. */
    public function save(?Recipe $recipe, array $data): Recipe
    {
        return DB::transaction(function () use ($recipe, $data) {
            $recipe ??= new Recipe();
            $recipe->fill(collect($data)->only(['recipe_name', 'output_unit', 'yield_quantity', 'notes', 'is_active'])->all())->save();

            $recipe->items()->delete();
            $recipe->items()->createMany(
                collect($data['items'])->map(fn ($i) => [
                    'product_id' => $i['product_id'],
                    'quantity_required' => $i['quantity_required'],
                ])->all()
            );

            return $recipe;
        });
    }

    /** Deletes an unused recipe; one that already has production plans is deactivated. */
    public function removeOrDeactivate(Recipe $recipe): string
    {
        if ($recipe->plans()->exists()) {
            $recipe->update(['is_active' => false]);

            return 'deactivated';
        }

        $recipe->delete(); // recipe_items cascade

        return 'deleted';
    }
}
