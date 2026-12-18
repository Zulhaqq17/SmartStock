<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Recipe;
use App\Services\RecipeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** MODULE 2 sub-module: recipes (bill of materials). Manager only (see routes). */
class RecipeController extends Controller
{
    public function __construct(private RecipeService $recipes)
    {
    }

    public function index(): View
    {
        return view('recipes.index', [
            'recipes' => Recipe::withCount('items')->orderBy('recipe_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('recipes.create', ['products' => $this->products()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = true;

        $this->recipes->save(null, $data);

        return redirect()->route('recipes.index')->with('success', 'Recipe created.');
    }

    public function edit(Recipe $recipe): View
    {
        return view('recipes.edit', [
            'recipe' => $recipe->load('items'),
            'products' => $this->products(),
        ]);
    }

    public function update(Request $request, Recipe $recipe): RedirectResponse
    {
        $data = $request->validate($this->rules($recipe));
        $data['is_active'] = $request->boolean('is_active');

        $this->recipes->save($recipe, $data);

        return redirect()->route('recipes.index')->with('success', 'Recipe updated. Existing daily quotas keep their old amounts.');
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        $result = $this->recipes->removeOrDeactivate($recipe);

        return redirect()->route('recipes.index')->with(
            'success',
            $result === 'deleted' ? 'Recipe deleted.' : 'This recipe has production plans, so it was deactivated instead of deleted.'
        );
    }

    private function products()
    {
        return Product::where('is_active', true)->orderBy('product_name')->get();
    }

    private function rules(?Recipe $recipe = null): array
    {
        return [
            'recipe_name' => ['required', 'string', 'max:150', Rule::unique('recipes', 'recipe_name')->ignore($recipe)],
            'output_unit' => ['required', 'string', 'max:30'],
            'yield_quantity' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity_required' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ];
    }
}
