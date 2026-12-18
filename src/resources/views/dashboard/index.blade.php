@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="container-fluid px-4">
    <h1 class="h3 mb-3">Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">SmartStock Inventory Overview</li>
    </ol>

    <!-- Summary Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-primary text-white mb-4">
                <div class="card-body">Total Products</div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <span class="fs-4 fw-bold">{{ $summary['total_products'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-warning text-white mb-4">
                <div class="card-body">Low Stock Items</div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <span class="fs-4 fw-bold">{{ $summary['low_stock_count'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-danger text-white mb-4">
                <div class="card-body">Expiring Batches (30 Days)</div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <span class="fs-4 fw-bold">{{ $summary['expiring_batches'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-success text-white mb-4">
                <div class="card-body">Total Batches Tracked</div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <span class="fs-4 fw-bold">{{ $summary['total_batches'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Graph -->
    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">Stock Movement Trend (Last 14 Days)</div>
                <div class="card-body">
                    <canvas id="movementChart" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header">Alert Overview</div>
                <div class="card-body">
                    <canvas id="alertsChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Tables Row -->
    <div class="row">
        <!-- Expiring Batches -->
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    Expiring Batches (Next 30 Days)
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Batch #</th>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Expiry Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($expiringBatches as $batch)
                                    <tr>
                                        <td>{{ $batch->batch_number }}</td>
                                        <td>{{ $batch->product->product_name ?? 'N/A' }}</td>
                                        <td>{{ $batch->current_quantity }}</td>
                                        <td><span class="text-danger fw-bold">{{ $batch->expiry_date }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center">No expiring batches found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Stock Movements -->
        <div class="col-xl-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-history me-1"></i>
                    Recent Stock Transactions
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Product</th>
                                    <th>Quantity Changed</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentMovements as $tx)
                                    <tr>
                                        <td>
                                            <span class="badge bg-{{ (float) $tx->quantity_changed > 0 ? 'success' : 'secondary' }}">
                                                {{ $tx->transaction_type }}
                                            </span>
                                        </td>
                                        <td>{{ $tx->batch->product->product_name ?? 'N/A' }}</td>
                                        <td>{{ $tx->quantity_changed }}</td>
                                        <td>{{ $tx->transaction_date }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center">No recent movements recorded.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const chartData = @json($chartData);

    new Chart(document.getElementById('movementChart'), {
        type: 'bar',
        data: {
            labels: chartData.movement_labels,
            datasets: [
                {
                    label: 'Stock In (+)',
                    data: chartData.stock_in,
                    backgroundColor: 'rgba(25, 135, 84, 0.75)',
                },
                {
                    label: 'Stock Out / Used (-)',
                    data: chartData.stock_out,
                    backgroundColor: 'rgba(220, 53, 69, 0.75)',
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    const alertsCanvas = document.getElementById('alertsChart');
    if (alertsCanvas) {
        const alertLabels = chartData.alert_labels ?? ['No Alerts'];
        const alertColorMap = {
            'Expired': '#dc3545',             // Red (danger)
            'Near expiry': '#fd7e14',         // Orange (near expiry)
            'Low stock': '#ffc107',           // Yellow (matches top Low Stock Items card)
            'Predicted spoilage': '#6c757d',  // Grey (secondary)
            'Reorder suggested': '#0d6efd',   // Blue (primary)
            'No Alerts': '#adb5bd',
        };

        new Chart(alertsCanvas, {
            type: 'doughnut',
            data: {
                labels: alertLabels,
                datasets: [{
                    data: chartData.alert_counts ?? [0],
                    backgroundColor: alertLabels.map(label => alertColorMap[label] ?? '#6c757d')
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
</script>
@endpush