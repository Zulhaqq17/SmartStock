<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\ProductionPlan;
use App\Models\StockTransaction;
use DomainException;
use Illuminate\Support\Facades\DB;

/** MODULE 2 sub-module: floor worker takes stock under a daily quota (FEFO, restricted) + Manager corrections. */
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

            // net usage = used (negative) + corrections (signed), shown as a positive number
            $net = (float) DB::table('stock_transactions as st')
                ->join('batches as b', 'b.id', '=', 'st.batch_id')
                ->where('st.production_plan_id', $plan->id)
                ->whereIn('st.transaction_type', ['used', 'correction'])
                ->where('b.product_id', $productId)
                ->sum('st.quantity_changed');
            $used = max(-$net, 0.0);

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

    /**
     * Manager fixes a wrong "used" entry: $actual is the REAL quantity that was taken.
     * Adds a linked 'correction' row (never edits the original) and adjusts the same batch.
     *
     * @return array{name:string, unit:string, effective:float, change:float}
     */
    public function correctEntry(int $planId, int $transactionId, float $actual, string $reason, int $userId): array
    {
        $actual = round($actual, 2);

        $result = DB::transaction(function () use ($planId, $transactionId, $actual, $reason, $userId) {
            $plan = ProductionPlan::whereKey($planId)->lockForUpdate()->firstOrFail();

            $tx = StockTransaction::whereKey($transactionId)
                ->where('production_plan_id', $plan->id)
                ->where('transaction_type', 'used')
                ->lockForUpdate()
                ->first();
            if (! $tx) {
                throw new DomainException('That entry does not belong to this quota.');
            }

            // what the entry counts for right now (original + earlier corrections)
            $already = (float) StockTransaction::where('corrects_transaction_id', $tx->id)->sum('quantity_changed');
            $effective = round(-((float) $tx->quantity_changed + $already), 2);

            $delta = round($actual - $effective, 2);   // positive = more was really taken
            if (abs($delta) < 0.005) {
                throw new DomainException('The quantity is already '.$this->fmt($effective).'. Nothing to correct.');
            }

            $batch = Batch::lockForUpdate()->findOrFail($tx->batch_id);
            $change = -$delta;                          // stock movement: + returns stock, - takes more
            $newQty = round((float) $batch->current_quantity + $change, 2);

            if ($newQty < 0) {
                throw new DomainException(
                    "Batch {$batch->batch_number} has only ".$this->fmt((float) $batch->current_quantity).' left, so it cannot cover this correction.'
                );
            }
            if ($newQty > 99999999.99) {
                throw new DomainException('The resulting batch quantity is too large.');
            }

            $batch->update([
                'current_quantity' => $newQty,
                'status' => $newQty <= 0 ? 'depleted' : ($batch->status === 'depleted' ? 'active' : $batch->status),
            ]);

            StockTransaction::create([
                'batch_id' => $batch->id,
                'production_plan_id' => $plan->id,
                'corrects_transaction_id' => $tx->id,
                'user_id' => $userId,
                'transaction_type' => 'correction',
                'quantity_changed' => $change,
                'remarks' => $reason,
                'transaction_date' => now(),
            ]);

            $product = $batch->product;

            return ['name' => $product->product_name, 'unit' => $product->unit_of_measure, 'effective' => $actual, 'change' => $change];
        });

        app(AlertService::class)->runAllChecks(); // stock changed, so refresh alerts

        return $result;
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2), '0'), '.');
    }
}
