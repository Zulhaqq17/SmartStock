<?php

namespace App\Http\Controllers;

use App\Models\ProductionPlan;
use App\Models\StockTransaction;
use App\Services\ProductionPlanService;
use App\Services\ProductionUsageService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** MODULE 2 sub-module: Production Worker page (today's quota and taking stock). */
class ProductionUseController extends Controller
{
    public function __construct(
        private ProductionPlanService $plans,
        private ProductionUsageService $usage,
    ) {
    }

    public function today(): View
    {
        $date = $this->usage->today();

        $list = ProductionPlan::with('recipe')
            ->whereDate('plan_date', $date)
            ->get()
            ->sortBy(fn ($p) => $p->recipe->recipe_name)
            ->values();

        $recent = $list->isEmpty() ? collect() : StockTransaction::with(['batch.product', 'user'])
            ->whereIn('production_plan_id', $list->pluck('id'))
            ->latest('transaction_date')
            ->limit(15)
            ->get();

        return view('production.today', [
            'date' => $date,
            'list' => $list,
            'progress' => $list->mapWithKeys(fn ($p) => [$p->id => $this->plans->progress($p)]),
            'recent' => $recent,
        ]);
    }

    public function use(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'production_plan_id' => ['required', 'integer', 'exists:production_plans,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $r = $this->usage->takeStock(
                (int) $data['production_plan_id'],
                (int) $data['product_id'],
                (float) $data['quantity'],
                (int) $request->user()->id,
                $data['remarks'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $batches = collect($r['taken'])
            ->map(fn ($t) => "{$t['batch']} (".rtrim(rtrim(number_format($t['qty'], 2), '0'), '.').')')
            ->implode(', ');

        return back()->with('success', "Recorded {$r['name']} taken from batch: {$batches}.");
    }
}
