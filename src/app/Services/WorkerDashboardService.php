<?php

namespace App\Services;

use App\Models\ProductionPlan;
use App\Models\StockTransaction;
use App\Models\User;

/** MODULE 2 sub-module: data for the Production Worker dashboard (reuses the quota services). */
class WorkerDashboardService
{
    public function __construct(
        private ProductionPlanService $plans,
        private ProductionUsageService $usage,
    ) {
    }

    public function forToday(User $user): array
    {
        $date = $this->usage->today();

        $list = ProductionPlan::with('recipe')
            ->whereDate('plan_date', $date)
            ->get()
            ->sortBy(fn ($p) => $p->recipe->recipe_name)
            ->values();

        $progress = $list->mapWithKeys(fn ($p) => [$p->id => $this->plans->progress($p)]);

        // ingredients at 80% or more of their allowance, highest first
        $watch = collect();
        foreach ($list as $plan) {
            foreach ($progress[$plan->id]['rows'] as $row) {
                if ($row['percent'] >= 80) {
                    $watch->push(['plan' => $plan, 'row' => $row]);
                }
            }
        }
        $watch = $watch->sortByDesc(fn ($w) => $w['row']['percent'])->values();

        // this worker's own entries against today's quotas, with the real quantity after corrections
        $mine = collect();
        if ($list->isNotEmpty()) {
            $corrections = StockTransaction::where('transaction_type', 'correction')
                ->whereIn('production_plan_id', $list->pluck('id'))
                ->get()
                ->groupBy('corrects_transaction_id');

            $mine = StockTransaction::with('batch.product')
                ->where('user_id', $user->id)
                ->where('transaction_type', 'used')
                ->whereIn('production_plan_id', $list->pluck('id'))
                ->latest('transaction_date')
                ->latest('id')
                ->limit(10)
                ->get()
                ->each(function ($t) use ($corrections) {
                    $t->effective_qty = round(-((float) $t->quantity_changed
                        + (float) $corrections->get($t->id, collect())->sum('quantity_changed')), 2);
                });
        }

        return [
            'date' => $date,
            'list' => $list,
            'progress' => $progress,
            'watch' => $watch,
            'mine' => $mine,
            'summary' => [
                'plans' => $list->count(),
                'near' => $watch->filter(fn ($w) => $w['row']['remaining'] > 0)->count(),
                'reached' => $watch->filter(fn ($w) => $w['row']['remaining'] <= 0)->count(),
                'my_takes' => $mine->count(),
            ],
        ];
    }
}
