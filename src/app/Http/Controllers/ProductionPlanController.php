<?php

namespace App\Http\Controllers;

use App\Models\ProductionPlan;
use App\Models\Recipe;
use App\Services\ProductionPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use App\Models\StockTransaction;
use App\Services\ProductionUsageService;
use DomainException;

/** MODULE 2 sub-module: daily production quota. Manager side. */
class ProductionPlanController extends Controller
{
    public function __construct(private ProductionPlanService $plans)
    {
    }

    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date']]);
        $date = $request->date('date') ?? today();

        $list = ProductionPlan::with(['recipe', 'creator'])
            ->whereDate('plan_date', $date)
            ->get()
            ->sortBy(fn ($p) => $p->recipe->recipe_name);

        return view('production.index', [
            'date' => $date,
            'list' => $list,
            'progress' => $list->mapWithKeys(fn ($p) => [$p->id => $this->plans->progress($p)]),
        ]);
    }

    public function create(): View
    {
        return view('production.create', ['recipes' => $this->activeRecipes()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipe_id' => ['required', Rule::exists('recipes', 'id')->where('is_active', true)],
            'plan_date' => ['required', 'date', 'after_or_equal:today'],
            'target_quantity' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (ProductionPlan::where('recipe_id', $data['recipe_id'])->whereDate('plan_date', $data['plan_date'])->exists()) {
            return back()->withInput()->withErrors(['recipe_id' => 'This recipe already has a quota for that date. Edit the existing one instead.']);
        }

        if (! $request->boolean('confirm_shortage')) {
            $recipe = Recipe::with('items')->findOrFail($data['recipe_id']);
            $shortages = $this->plans->checkStock(
                $this->plans->requirements($recipe, (float) $data['target_quantity']),
                $data['plan_date'],
            );
            if ($shortages) {
                return back()->withInput()->with('shortages', $shortages);
            }
        }

        $plan = $this->plans->createPlan($data, $request->user()->id);

        return redirect()->route('production_plans.show', $plan)->with('success', 'Daily quota created.');
    }

    /** Manager fixes a wrongly keyed "taken" quantity (adds a linked correction, keeps the original). */
    public function correct(Request $request, ProductionPlan $plan, StockTransaction $transaction, ProductionUsageService $usage): RedirectResponse
    {
        $data = $request->validate([
            'actual_quantity' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $r = $usage->correctEntry($plan->id, $transaction->id, (float) $data['actual_quantity'], $data['reason'], (int) $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $fmt = fn (float $n) => rtrim(rtrim(number_format(abs($n), 2), '0'), '.');

        return back()->with('success', "{$r['name']} corrected to {$fmt($r['effective'])} {$r['unit']}. Stock ".($r['change'] > 0 ? 'returned' : 'deducted').": {$fmt($r['change'])} {$r['unit']}.");
    }

    public function show(ProductionPlan $plan): View
    {
        $plan->load(['recipe', 'creator']);

        return view('production.show', [
            'plan' => $plan,
            'progress' => $this->plans->progress($plan),
            'entries' => $this->plans->entries($plan),
        ]);
    }

    public function edit(ProductionPlan $plan): View|RedirectResponse
    {
        if ($plan->plan_date->lt(today())) {
            return redirect()->route('production_plans.show', $plan)->with('error', 'Past quotas cannot be edited.');
        }

        return view('production.edit', ['plan' => $plan->load('recipe')]);
    }

    public function update(Request $request, ProductionPlan $plan): RedirectResponse
    {
        if ($plan->plan_date->lt(today())) {
            return redirect()->route('production_plans.show', $plan)->with('error', 'Past quotas cannot be edited.');
        }

        $data = $request->validate([
            'target_quantity' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $request->boolean('confirm_shortage')) {
            $plan->load('items');
            $shortages = $this->plans->checkStock(
                $this->plans->scaledRequirements($plan, (float) $data['target_quantity']),
                $plan->plan_date->toDateString(),
                $plan->id,
            );
            if ($shortages) {
                return back()->withInput()->with('shortages', $shortages);
            }
        }

        $this->plans->updatePlan($plan, $data);

        return redirect()->route('production_plans.show', $plan)->with('success', 'Quota updated.');
    }

    public function destroy(ProductionPlan $plan): RedirectResponse
    {
        if ($this->plans->hasUsage($plan)) {
            return back()->with('error', 'Stock has already been taken against this quota, so it cannot be deleted.');
        }

        $date = $plan->plan_date->toDateString();
        $plan->delete(); // items cascade

        return redirect()->route('production_plans.index', ['date' => $date])->with('success', 'Quota deleted.');
    }

    private function activeRecipes()
    {
        return Recipe::where('is_active', true)->orderBy('recipe_name')->get();
    }
}
