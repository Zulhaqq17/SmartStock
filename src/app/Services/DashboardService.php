<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Collection;
use App\Models\Product;
use App\Models\Batch;
use App\Models\Alert;
use App\Models\StockMovement;
use App\Models\StockTransaction;

/**
 * MODULE 6: Inventory Dashboard and Reporting
 * Owner: TODO (name)
 * Reads data produced by the other modules. Build the UI with the seed data first.
 */
class DashboardService
{
    /** TODO: numbers for the summary cards (products, open alerts, expired batches...). */
    public function getSummaryCounts(): array
    {
        return [
            'total_products' => Product::count(),
            'expiring_batches' => Batch::where('expiry_date', '<=', now()->addDays(30))->count(),
            'low_stock_count' => $this->getLowStockItems()->count(),
            'total_batches' => Batch::count(),
        ];
    }

    /** Active products whose usable (non-expired) stock <= min_stock_level (matches AlertService). */
    public function getLowStockItems(): Collection
    {
        return Product::where('is_active', true)
            ->where('min_stock_level', '>', 0)
            ->withSum(['batches' => function ($query) {
                $query->where(function ($q) {
                    $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString());
                });
            }], 'current_quantity')
            ->get()
            ->filter(fn ($product) => (float) ($product->batches_sum_current_quantity ?? 0) <= (float) $product->min_stock_level);
    }

    /** TODO: batches expiring within $days days (and already expired), earliest first. */
    public function getExpiringBatches(int $days = 30): Collection
    {
        return Batch::with('product')
        ->where('expiry_date', '<=', now()->addDays($days))
        ->orderBy('expiry_date', 'asc')
        ->get();
    }

    /** TODO: latest N stock transactions. */
    public function getRecentMovements(int $limit = 10): Collection
    {
        return StockTransaction::with(['batch.product', 'user'])
        -> latest('transaction_date')
        -> limit($limit)
        ->get();
    }

    /** TODO: rows for the basic inventory report (add CSV export later). */
    public function getInventoryReportData(array $filters = []): Collection
    {
        $query = Product::with(['category', 'batches']);

        if (!empty($filters['category_id'])){
            $query->where('category_id', $filters['category_id']);
        }

        return $query->get();
    }

    public function getChartData(int $days = 14): array{
        $startDate = now()->subDays($days -1)->startOfDay();

        $transactions = StockTransaction::where('transaction_date', '>=', $startDate)
            ->orderBy('transaction_date')
            ->get()
            ->groupBy(fn ($tx) => $tx->transaction_date?->format('Y-m-d') ?? 'Unknown');
        
        $labels = [];
        $stockIn = [];
        $stockOut = [];

        for ($i = $days -1; $i >=0; $i--){
            $dateKey = now()->subDays($i)->format('Y-m-d');
            $dayTx = $transactions->get($dateKey, collect());

            $labels[] = now()->subDays($i)->format('d M');
            $stockIn[] = round((float) $dayTx->where ('quantity_changed', '>', 0)->sum('quantity_changed'), 2);
            $stockOut[] = round(abs((float) $dayTx->where('quantity_changed', '<', 0)->sum('quantity_changed')), 2);

        }

        $batchStatuses = Batch::selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        
        $alertData = $this->getAlertChartData();
        
        return [
            'movement_labels' => $labels,
            'stock_in' => $stockIn,
            'stock_out' => $stockOut,
            'batch_status_labels' => ['Active', 'Near Expiry', 'Expired', 'Depleted', 'Deactivated'],
            'batch_status_counts' => [
                (int) ($batchStatuses['active'] ?? 0),
                (int) ($batchStatuses['near_expiry'] ?? 0),
                (int) ($batchStatuses['expired'] ?? 0),
                (int) ($batchStatuses['depleted'] ?? 0),
                (int) ($batchStatuses['deactivated'] ?? 0),
            ],
            'alert_labels' => $alertData['labels'],
            'alert_counts' => $alertData['counts'],
        ];
    }

    private function getAlertChartData(): array
    {
        $alerts = Alert::where('is_resolved', false)->get();

        if ($alerts->isEmpty()){
            return [
                'labels' => ['No Alerts'],
                'counts' => [0],
            ];
        }

        $first = $alerts->first();

        if (isset($first->alert_type)) {
            $grouped = $alerts->groupBy('alert_type')->map->count();
        } elseif (isset($first->type)) {
            $grouped = $alerts->groupBy('type')->map->count();
        } elseif (isset($first->status)) {
            $grouped = $alerts->groupBy('status')->map->count();
        } else {
            return [
                'labels' => ['Total Alerts'],
                'counts' => [$alerts->count()],
            ];
        }

        return [
            'labels' => $grouped->keys()->map(fn ($k) => ucfirst(str_replace('_', ' ', (string) $k)))->values()->all(),
            'counts' => $grouped->values()->map(fn ($v) => (int) $v)->all(),
        ];
    }
}
