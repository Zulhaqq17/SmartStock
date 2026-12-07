<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller{
    public function __construct (private ReportService $reportService)
    {

    }

    public function index(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $movementSummary = $this->reportService->getMovementSummary($startDate, $endDate);
        $lowStockProducts = $this->reportService->getLowStockReport();
        $expiringBatches = $this->reportService->getExpiringReport();

        return view('reports.index', compact(
            'movementSummary',
            'lowStockProducts',
            'expiringBatches',
            'startDate',
            'endDate'
        ));
    }
}