<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\ProductionPlan;
use App\Models\StockTransaction;
use DomainException;
use Illuminate\Support\Facades\DB;

/** MODULE 2 sub-module: floor worker takes stock under a daily quota (FEFO, restricted). */
class ProductionUsageService
{
    /** "Today" in Malaysia time. Module 4 also displays Asia/Kuala_Lumpur. */
    public function today(): string
    {
        return now('Asia/Kuala_Lumpur')->toDateString();
    }

    /**
     * Takes $qty of a quota ingredient from the earliest-expiring usable batches.
     * Throws DomainException with a worker-friendly message when it must be refused.
     *
     * @return array{name:string, unit:string, taken:array, remaining:float}
     */
    public function takeStock(int $planId, int $productId, float $qty, int $userId, ?string $remarks = null): array
    {
        $qty = round($qty, 2);

        $result = DB::transaction(function () use ($planId, $productId, $qty, $userId, $remarks) {
            $today = $this->today();

            // lock the plan so concurrent takes for the same quota queue up
            $plan = ProductionPlan::whereKey($planId)->lockForUpdate()->firstOrFail();

            if ($plan->plan_date->toDateString() !== $today) {
                throw new DomainException('This quota is not for today.');
            }

            $item = $plan->items()->with('product')->where('product_id', $productId)->first();
            if (! $item) {
                throw new DomainException('That ingredient is not part of this quota.');
            }
            $name = $item->product->product_name;
            $unit = $item->product->unit_of_measure;

            $used = (float) DB::table('stock_transactions as st')
                ->join('batches as b', 'b.id', '=', 'st.batch_id')
                ->where('st.production_plan_id', $plan->id)
                ->where('st.transaction_type', 'used')
                ->where('b.product_id', $productId)
                ->sum(DB::raw('ABS(st.quantity_changed)'));

            $remaining = round((float) $item->allowed_quantity - $used, 2);
            if ($qty > $remaining + 0.00001) {
                throw new DomainException(
                    "Quota limit reached for {$name}: only ".$this->fmt(max($remaining, 0))." {$unit} left. Ask the Manager to increase the target."
                );
            }

            // FEFO: earliest expiry first, batches without expiry last, never expired batches
            $batches = Batch::where('product_id', $productId)
                ->where('current_quantity', '>', 0)
                ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today))
                ->orderByRaw('expiry_date IS NULL')
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = round((float) $batches->sum('current_quantity'), 2);
            if ($qty > $available + 0.00001) {
                throw new DomainException(
                    "Not enough usable {$name} in stock (available: ".$this->fmt($available)." {$unit}). Tell Warehouse."
                );
            }

            $left = $qty;
            $taken = [];
            foreach ($batches as $batch) {
                if ($left <= 0) {
                    break;
                }
                $take = min((float) $batch->current_quantity, $left);
                $newQty = round((float) $batch->current_quantity - $take, 2);

                $batch->update([
                    'current_quantity' => $newQty,
                    'status' => $newQty <= 0 ? 'depleted' : $batch->status,
                ]);

                StockTransaction::create([
                    'batch_id' => $batch->id,
                    'production_plan_id' => $plan->id,
                    'user_id' => $userId,
                    'transaction_type' => 'used',
                    'quantity_changed' => -$take,
                    'remarks' => $remarks,
                ]);

                $taken[] = ['batch' => $batch->batch_number, 'qty' => $take];
                $left = round($left - $take, 2);
            }

            return ['name' => $name, 'unit' => $unit, 'taken' => $taken, 'remaining' => max($remaining - $qty, 0)];
        });
        app(AlertService::class)->runAllChecks(); // same refresh Module 4 does after a movement

        return $result;
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2), '0'), '.');
    }
}
