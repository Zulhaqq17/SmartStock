<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class reportService{
    public function getMovementSummary(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $transactions = StockTransaction::with('product')
            ->whereBetween('transaction_date', [$start, $end])
            ->orderByDesc('transaction_date')
            ->get();

            $totalIn = $transactions->where('type', 'IN')->sum('quantity');
            $totalOut = $transactions->where('type', 'OUT')->sum('quantity');

            return [
                'transactions' => $transactions,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'net_change' => $totalIn - $totalOut,
            ];
    }

    public function getLowStockReport()
    {
        return Product::withSum('batches as current_stock', 'current_quantity')
            -> get()
            ->filter(function ($product){
                $stock = $product->current_stock ?? 0;
                return $stock <= $product->min_stock_level;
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