<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Reports - SmartStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .tab-pane {
                display: block !important;
                opacity: 1 !important;
            }
        }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0 fw-bold">Inventory Reports</h1>
        <div class="d-flex gap-2 no-print">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
                &larr; Back to Dashboard
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                Print Report
            </button>
        </div>
    </div>

    {{-- Date Filter Form --}}
    <form method="GET" href="{{ route('reports') }}" class="row g-3 align-items-end mb-4 no-print">
        <input type="hidden" name="type" id="activeReportType" value="{{ $type ?? 'movement' }}">

        <div class="col-md-3">
            <label for="start_date" class="form-label">Start Date</label>
            <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="form-control">
        </div>

        <div class="col-md-3">
            <label for="end_date" class="form-label">End Date</label>
            <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="form-control">
        </div>

        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('reports') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Stock In</div>
                    <div class="h3 fw-bold text-success mb-0">{{ $movementSummary['total_in'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Stock Out</div>
                    <div class="h3 fw-bold text-danger mb-0">{{ $movementSummary['total_out'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small mb-1">Net Change</div>
                    <div class="h3 fw-bold text-dark mb-0">{{ $movementSummary['net_change'] ?? 0 }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Report Navigation Tabs --}}
    <ul class="nav nav-tabs mb-3 no-print" id="reportTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ ($type ?? 'movement') === 'movement' ? 'active' : '' }}"
                    id="movement-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#movement-pane"
                    type="button"
                    role="tab">
                Stock Movements
                <span class="badge bg-secondary ms-1">{{ count($movementSummary['transactions'] ?? []) }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ ($type ?? '') === 'low_stock' ? 'active' : '' }}"
                    id="low-stock-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#low-stock-pane"
                    type="button"
                    role="tab">
                Low Stock Items
                <span class="badge bg-danger ms-1">{{ count($lowStockProducts ?? []) }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ ($type ?? '') === 'expiring' ? 'active' : '' }}"
                    id="expiring-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#expiring-pane"
                    type="button"
                    role="tab">
                Expiring Batches
                <span class="badge bg-warning text-dark ms-1">{{ count($expiringBatches ?? []) }}</span>
            </button>
        </li>
    </ul>

    {{-- Tab Content --}}
    <div class="tab-content bg-white p-3 rounded shadow-sm" id="reportTabsContent">
        {{-- Tab 1: Stock Movements --}}
        <div class="tab-pane fade {{ ($type ?? 'movement') === 'movement' ? 'show active' : '' }}"
             id="movement-pane"
             role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Stock Movements ({{ $startDate }} to {{ $endDate }})</h5>
                <a href="{{ route('reports.export', ['type' => 'movement', 'start_date' => $startDate, 'end_date' => $endDate]) }}"
                   class="btn btn-success btn-sm no-print">
                    Download CSV
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movementSummary['transactions'] ?? [] as $tx)
                            @php
                                $typeLower = strtolower(trim((string) $tx->transaction_type));
                            @endphp
                            <tr>
                                <td>{{ $tx->transaction_date }}</td>
                                <td>{{ $tx->batch->product->name ?? $tx->batch->product->product_name ?? 'N/A' }}</td>
                                <td>
                                    <span class="badge {{ $typeLower === 'received' ? 'bg-success' : ($typeLower === 'used' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                        {{ ucfirst($tx->transaction_type) }}
                                    </span>
                                </td>
                                <td>{{ $tx->quantity_changed }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">No stock transactions found for this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tab 2: Low Stock Items --}}
        <div class="tab-pane fade {{ ($type ?? '') === 'low_stock' ? 'show active' : '' }}"
             id="low-stock-pane"
             role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Low Stock Items</h5>
                <a href="{{ route('reports.export', ['type' => 'low_stock', 'start_date' => $startDate, 'end_date' => $endDate]) }}"
                   class="btn btn-success btn-sm no-print">
                    Download CSV
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Current Stock</th>
                            <th>Min. Stock Level</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lowStockProducts ?? [] as $product)
                            <tr>
                                <td>{{ $product->name ?? $product->product_name ?? 'N/A' }}</td>
                                <td>{{ $product->current_stock ?? 0 }}</td>
                                <td>{{ $product->min_stock_level ?? 0 }}</td>
                                <td><span class="badge bg-danger">Low Stock</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">All products are above minimum stock levels.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tab 3: Expiring Batches --}}
        <div class="tab-pane fade {{ ($type ?? '') === 'expiring' ? 'show active' : '' }}"
             id="expiring-pane"
             role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Expiring Batches (Next 30 Days)</h5>
                <a href="{{ route('reports.export', ['type' => 'expiring', 'start_date' => $startDate, 'end_date' => $endDate]) }}"
                   class="btn btn-success btn-sm no-print">
                    Download CSV
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Batch</th>
                            <th>Product</th>
                            <th>Remaining Qty</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($expiringBatches ?? [] as $batch)
                            <tr>
                                <td>{{ $batch->batch_number ?? $batch->batch_code ?? $batch->id }}</td>
                                <td>{{ $batch->product->name ?? $batch->product->product_name ?? 'N/A' }}</td>
                                <td>{{ $batch->current_quantity ?? 0 }}</td>
                                <td>{{ $batch->expiry_date }}</td>
                                <td><span class="badge bg-warning text-dark">Near Expiry</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No batches expiring within 30 days.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('#reportTabs button[data-bs-toggle="tab"]').forEach((tab) => {
    tab.addEventListener('shown.bs.tab', (event) => {
        const target = event.target.getAttribute('data-bs-target');
        const map = {
            '#movement-pane': 'movement',
            '#low-stock-pane': 'low_stock',
            '#expiring-pane': 'expiring'
        };
        const input = document.getElementById('activeReportType');
        if (input && map[target]) {
            input.value = map[target];
        }
    });
});
</script>
</body>
</html>