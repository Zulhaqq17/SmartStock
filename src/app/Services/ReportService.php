<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockTransaction;
use Carbon\Carbon;

class ReportService
{
    public function getMovementSummary(string $startDate, string$endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $transactions = StockTransaction::with('batch.product')
            ->whereBetween('transaction_date', [$start,$end])
            ->orderByDesc('transaction_date')
            ->get();

        $totalIn = $transactions->filter(function ($tx) {
            return strtolower(trim((string) $tx->transaction_type)) === 'received';
        })->sum(fn ($tx) => abs((float)$tx->quantity_changed));

        $totalOut = $transactions->filter(function ($tx) {
            return strtolower(trim((string) $tx->transaction_type)) === 'used';
        })->sum(fn ($tx) => abs((float)$tx->quantity_changed));

        $adjustmentNet = $transactions->filter(function ($tx) {
            return strtolower(trim((string) $tx->transaction_type)) === 'adjustment';
        })->sum(fn ($tx) => (float)$tx->quantity_changed);

        return [
            'transactions' => $transactions,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'net_change' => ($totalIn - $totalOut) +$adjustmentNet,
        ];
    }

    public function getLowStockReport()
    {
        return Product::withSum('batches as current_stock', 'current_quantity')
            ->get()
            ->filter(function ($product) {
                $stock =$product->current_stock ?? 0;
                return $stock <=$product->min_stock_level;
            })
            ->values();
    }

    public function getExpiringReport(int $days = 30)
    {
        return Batch::with('product')
            ->where('current_quantity', '>', 0)
            ->whereDate('expiry_date', '<=', Carbon::now()->addDays($days))
            ->orderBy('expiry_date', 'asc')
            ->get();
    }
}