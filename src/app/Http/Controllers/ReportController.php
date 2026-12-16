<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService)
    {
    }

    public function index(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $type = $request->input('type', 'movement');

        $movementSummary = $this->reportService->getMovementSummary($startDate, $endDate);
        $lowStockProducts = $this->reportService->getLowStockReport();
        $expiringBatches = $this->reportService->getExpiringReport();

        return view('reports.index', compact(
            'movementSummary',
            'lowStockProducts',
            'expiringBatches',
            'startDate',
            'endDate',
            'type'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $type = $request->input('type', 'movement');

        $filename = match ($type) {
            'low_stock' => 'smartstock-low-stock-report-' . now()->toDateString() . '.csv',
            'expiring' => 'smartstock-expiring-batches-' . now()->toDateString() . '.csv',
            default => "smartstock-movements-{$startDate}-to-{$endDate}.csv",
        };

        return response()->streamDownload(function () use ($type, $startDate, $endDate) {
            $handle = fopen('php://output', 'w');

            if ($type === 'low_stock') {
                fputcsv($handle, ['Product', 'Current Stock', 'Min. Stock Level', 'Status']);
                foreach ($this->reportService->getLowStockReport() as $product) {
                    fputcsv($handle, [
                        data_get($product, 'name') ?? data_get($product, 'product_name') ?? 'N/A',
                        data_get($product, 'current_stock', 0),
                        data_get($product, 'min_stock_level', 0),
                        'Low Stock',
                    ]);
                }
            } elseif ($type === 'expiring') {
                fputcsv($handle, ['Batch', 'Product', 'Remaining Qty', 'Expiry Date', 'Status']);
                foreach ($this->reportService->getExpiringReport() as $batch) {
                    fputcsv($handle, [
                        data_get($batch, 'batch_number') ?? data_get($batch, 'batch_code') ?? data_get($batch, 'id'),
                        data_get($batch, 'batch.product.name')
                            ?? data_get($batch, 'batch.product.product_name')
                            ?? data_get($batch, 'product.name')
                            ?? data_get($batch, 'product.product_name')
                            ?? 'N/A',
                        data_get($batch, 'current_quantity', 0),
                        data_get($batch, 'expiry_date'),
                        'Near Expiry',
                    ]);
                }
            } else {
                $summary = $this->reportService->getMovementSummary($startDate, $endDate);
                fputcsv($handle, ['Date', 'Product', 'Type', 'Quantity']);
                foreach ($summary['transactions'] ?? [] as $tx) {
                    fputcsv($handle, [
                        data_get($tx, 'transaction_date'),
                        data_get($tx, 'batch.product.name')
                            ?? data_get($tx, 'batch.product.product_name')
                            ?? data_get($tx, 'product.name')
                            ?? 'N/A',
                        data_get($tx, 'transaction_type'),
                        data_get($tx, 'quantity_changed', 0),
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}