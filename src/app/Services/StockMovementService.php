<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

/**
 * MODULE 4: Stock Movement and Quantity Tracking.
 * Implements stock movement, transaction history and batch choices.
 */
class StockMovementService
{
    public const TYPES = ['received', 'used', 'adjustment', 'wastage'];

    /** Types shown in history filters. 'correction' is created only by the Manager on a quota. */
    public const FILTER_TYPES = ['received', 'used', 'adjustment', 'wastage', 'correction'];

    public const WASTE_REASONS = ['Spoiled', 'Expired', 'Damaged', 'Spilled', 'Contaminated', 'Other'];

    /**
     * Store a signed stock change and update the batch atomically.
     * 'received' is positive; 'used' and 'wastage' are negative; 'adjustment' may be either.
     */
    public function recordMovement(
        int $batchId,
        int $userId,
        string $type,
        float $quantity,
        ?string $remarks = null,
        ?string $wasteReason = null,
    ): bool {
        if (! in_array($type, self::TYPES, true)
            || ! is_finite($quantity)
            || round($quantity, 2) == 0.0
            || ($type !== 'adjustment' && $quantity <= 0)
            || ($type === 'wastage' && ! in_array($wasteReason, self::WASTE_REASONS, true))) {
            return false;
        }

        $change = match ($type) {
            'received' => abs($quantity),
            'used', 'wastage' => -abs($quantity),
            'adjustment' => $quantity,
        };
        $change = round($change, 2);

        $saved = DB::transaction(function () use ($batchId, $userId, $type, $change, $remarks, $wasteReason): bool {
            $batch = Batch::query()->lockForUpdate()->find($batchId);
            if (! $batch) {
                return false;
            }

            // expired stock may not be used in production, but it MAY be written off as wastage
            if ($type === 'used' && $batch->expiry_date && $batch->expiry_date->lt(today())) {
                return false;
            }

            $updated = round((float) $batch->current_quantity + $change, 2);
            if ($updated < 0 || $updated > 99999999.99) {
                return false;
            }

            $batch->current_quantity = $updated;
            $batch->save();

            StockTransaction::create([
                'batch_id' => $batch->id,
                'user_id' => $userId,
                'transaction_type' => $type,
                'quantity_changed' => $change,
                'remarks' => $remarks,
                'waste_reason' => $type === 'wastage' ? $wasteReason : null,
                'transaction_date' => now(),
            ]);

            return true;
        });

        if ($saved) {
            app(AlertService::class)->runAllChecks();
        }

        return $saved;
    }

    public function getHistory(array $filters = []): Collection
    {
        $query = StockTransaction::query()->with(['batch.product', 'user']);

        if (! empty($filters['product_id'])) {
            $query->whereHas('batch', function ($batchQuery) use ($filters) {
                $batchQuery->where('product_id', $filters['product_id']);
            });
        }

        if (! empty($filters['batch_id'])) {
            $query->where('batch_id', $filters['batch_id']);
        }

        if (! empty($filters['type'])) {
            $query->where('transaction_type', $filters['type']);
        }

        if (! empty($filters['date_from'])) {
            $fromUtc = Carbon::parse($filters['date_from'], 'Asia/Kuala_Lumpur')
                ->startOfDay()
                ->setTimezone('UTC')
                ->toDateTimeString();

            $query->where('transaction_date', '>=', $fromUtc);
        }

        if (! empty($filters['date_to'])) {
            $toUtc = Carbon::parse($filters['date_to'], 'Asia/Kuala_Lumpur')
                ->addDay()
                ->startOfDay()
                ->setTimezone('UTC')
                ->toDateTimeString();

            $query->where('transaction_date', '<', $toUtc);
        }

        return $query->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    /** Total wastage per product since midnight (Malaysia time), biggest first. For the Manager card. */
    public function getWastageToday(): BaseCollection
    {
        $startUtc = Carbon::now('Asia/Kuala_Lumpur')->startOfDay()->setTimezone('UTC')->toDateTimeString();

        return DB::table('stock_transactions as st')
            ->join('batches as b', 'b.id', '=', 'st.batch_id')
            ->join('products as p', 'p.id', '=', 'b.product_id')
            ->where('st.transaction_type', 'wastage')
            ->where('st.transaction_date', '>=', $startUtc)
            ->groupBy('p.id', 'p.product_name', 'p.unit_of_measure')
            ->selectRaw('p.product_name, p.unit_of_measure, SUM(ABS(st.quantity_changed)) as qty')
            ->orderByDesc('qty')
            ->get();
    }

    public function getAvailableBatches(int $productId): Collection
    {
        return Batch::query()->with('product')
            ->where('product_id', $productId)
            ->where('current_quantity', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today());
            })
            ->orderBy('expiry_date')->get();
    }

    public function getProducts(): Collection
    {
        return Product::query()->orderBy('product_name')->get();
    }

    /** Non-expired batches, plus expired batches that still hold stock (needed for wastage write-offs). */
    public function getBatchOptions(): Collection
    {
        return Batch::query()->with('product')
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhereDate('expiry_date', '>=', today())
                    ->orWhere('current_quantity', '>', 0);
            })
            ->orderBy('product_id')->orderBy('expiry_date')->get();
    }
}
