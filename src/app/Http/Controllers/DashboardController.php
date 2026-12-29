<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\DashboardService;
use App\Services\WorkerDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * MODULE 6: Inventory Dashboard and Reporting
 * Owner: TODO (name)
 */
class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    /** Production Workers get their own job-focused dashboard; everyone else gets the inventory overview. */
    public function index(Request $request, WorkerDashboardService $worker): View
    {
        if ($request->user()->hasRole(Role::PRODUCTION)) {
            return view('dashboard.worker', $worker->forToday($request->user()));
        }

        return view('dashboard.index', [
            'summary' => $this->dashboard->getSummaryCounts(),
            'lowStockItems' => $this->dashboard->getLowStockItems(),
            'expiringBatches' => $this->dashboard->getExpiringBatches(),
            'recentMovements' => $this->dashboard->getRecentMovements(),
            'chartData' => $this->dashboard->getChartData(),
        ]);
    }

    public function reports(): View
    {
        return view('dashboard.reports', ['rows' => $this->dashboard->getInventoryReportData()]);
    }
}
