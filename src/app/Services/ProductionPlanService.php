<?php

namespace App\Services;

use App\Models\ProductionPlan;
use App\Models\Recipe;
use Illuminate\Support\Facades\DB;

class ProductionPlanService
{
    public function createPlan(array $data, int $userId): ProductionPlan
    {
        return DB::transaction(function () use ($data, $userId) {
            $recipe = Recipe::with('items')->findOrFail($data['recipe_id']);

            $plan = ProductionPlan::create([
                'recipe_id' => $recipe->id,
                'plan_date' => $data['plan_date'],
                'target_quantity' => $data['target_quantity'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($recipe->items as $item) {
                // rounded UP to 2 decimals so tiny quantities never become 0
                $allowed = ceil($item->quantity_required * $plan->target_quantity / $recipe->yield_quantity * 100) / 100;
                $plan->items()->create(['product_id' => $item->product_id, 'allowed_quantity' => $allowed]);
            }

            return $plan;
        });
    }

    /** Changing the target rescales the saved allowances, so later recipe edits do not leak in. */
    public function updatePlan(ProductionPlan $plan, array $data): ProductionPlan
    {
        return DB::transaction(function () use ($plan, $data) {
            $factor = (float) $data['target_quantity'] / (float) $plan->target_quantity;

            $plan->update(['target_quantity' => $data['target_quantity'], 'notes' => $data['notes'] ?? null]);

            foreach ($plan->items as $item) {
                $item->update(['allowed_quantity' => ceil($item->allowed_quantity * $factor * 100) / 100]);
            }

            return $plan;
        });
    }

    /** [product_id => quantity used] from "used" stock transactions linked to this plan. */
    public function usageByProduct(ProductionPlan $plan): array
    {
        return DB::table('stock_transactions as st')
            ->join('batches as b', 'b.id', '=', 'st.batch_id')
            ->where('st.production_plan_id', $plan->id)
            ->where('st.transaction_type', 'used')
            ->groupBy('b.product_id')
            ->selectRaw('b.product_id, SUM(ABS(st.quantity_changed)) as used')
            ->pluck('used', 'product_id')
            ->all();
    }

    /** Per-ingredient rows plus the overall percentage, for the manager UI (and later the worker UI). */
    public function progress(ProductionPlan $plan): array
    {
        $plan->loadMissing('items.product');
        $used = $this->usageByProduct($plan);

        $stock = DB::table('batches')
            ->whereIn('product_id', $plan->items->pluck('product_id'))
            ->where('current_quantity', '>', 0)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(current_quantity) as qty')
            ->pluck('qty', 'product_id');

        $rows = $plan->items->map(function ($item) use ($used, $stock) {
            $allowed = (float) $item->allowed_quantity;
            $usedQty = (float) ($used[$item->product_id] ?? 0);

            return [
                'product' => $item->product,
                'allowed' => $allowed,
                'used' => $usedQty,
                'remaining' => max($allowed - $usedQty, 0),
                'percent' => $allowed > 0 ? round($usedQty / $allowed * 100, 1) : 0,
                'over' => $usedQty > $allowed,
                'available' => (float) ($stock[$item->product_id] ?? 0),
            ];
        });

        return [
            'rows' => $rows,
            'overall' => $rows->isEmpty() ? 0 : round($rows->avg(fn ($r) => min($r['percent'], 100)), 1),
            'hasOver' => $rows->contains('over', true),
        ];
    }

        /** [product_id => quantity needed] for a recipe at a target quantity (same rounding as createPlan). */
    public function requirements(Recipe $recipe, float $target): array
    {
        $recipe->loadMissing('items');

        return $recipe->items->mapWithKeys(fn ($i) => [
            $i->product_id => ceil($i->quantity_required * $target / $recipe->yield_quantity * 100) / 100,
        ])->all();
    }

    /** Needed amounts for an existing plan after its target changes. */
    public function scaledRequirements(ProductionPlan $plan, float $newTarget): array
    {
        $factor = $newTarget / (float) $plan->target_quantity;

        return $plan->items->mapWithKeys(fn ($i) => [
            $i->product_id => ceil($i->allowed_quantity * $factor * 100) / 100,
        ])->all();
    }

    /**
     * Compares needed amounts with usable stock on $date.
     * Returns a list of shortages: [['name', 'unit', 'needed', 'available', 'short'], ...] (empty = enough).
     */
    public function checkStock(array $needed, string $date, ?int $ignorePlanId = null): array
    {
        if ($needed === []) {
            return [];
        }

        $stock = DB::table('batches')
            ->whereIn('product_id', array_keys($needed))
            ->where('current_quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $date))
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(current_quantity) as qty')
            ->pluck('qty', 'product_id');

        // stock already promised to other quotas on the same date
        $reserved = [];
        $others = ProductionPlan::with('items')->whereDate('plan_date', $date)
            ->when($ignorePlanId, fn ($q, $id) => $q->where('id', '!=', $id))->get();
        foreach ($others as $other) {
            $used = $this->usageByProduct($other);
            foreach ($other->items as $item) {
                $reserved[$item->product_id] = ($reserved[$item->product_id] ?? 0)
                    + max((float) $item->allowed_quantity - (float) ($used[$item->product_id] ?? 0), 0);
            }
        }

        $products = \App\Models\Product::whereIn('id', array_keys($needed))->get()->keyBy('id');
        $shortages = [];

        foreach ($needed as $productId => $qty) {
            $available = max((float) ($stock[$productId] ?? 0) - ($reserved[$productId] ?? 0), 0);

            if ($available + 0.00001 < $qty) {
                $shortages[] = [
                    'name' => $products[$productId]->product_name,
                    'unit' => $products[$productId]->unit_of_measure,
                    'needed' => (float) $qty,
                    'available' => $available,
                    'short' => round($qty - $available, 2),
                ];
            }
        }

        return $shortages;
    }

    /** For the worker side / Module 4: how much more of a product may be taken under this plan. */
    public function remainingAllowance(ProductionPlan $plan, int $productId): float
    {
        $allowed = (float) $plan->items()->where('product_id', $productId)->value('allowed_quantity');
        $used = (float) ($this->usageByProduct($plan)[$productId] ?? 0);

        return max($allowed - $used, 0);
    }

    public function hasUsage(ProductionPlan $plan): bool
    {
        return DB::table('stock_transactions')->where('production_plan_id', $plan->id)->exists();
    }
}
