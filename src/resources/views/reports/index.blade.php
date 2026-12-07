@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h2 class = "mb-4">Inventory Reports</h2>

    {{-- Date Filter Form --}}
    <form method = "GET" action = "{{ route('reports') }}" class = "row g-3 mb-4">
        <div class = "col-md-4">
            <label for = "start_date" class = "form-label">Start Date</label>
            <input type = "date" id = "start_date" name="start_date" value = "{{ $startDate }}" class = "form-control">
        </div>
        <div class = "col-md-4">
            <label for = "end_date" class = "form-label">End Date</label>
            <input type = "date" id="end_date" name="end_date" value = "{{ $endDate }}" class = "form-control">
        </div>
        <div class = "col-md-4 d-flex align-items-end">
            <button type = "submit" class = "btn btn-primary">Filter</button>
        </div>
    </form>

    {{-- Stock Movement Summary Cards --}}
     <div class = "row g-3 mb-4">
        <div class = "col-md-4">
            <div class = "card p-3">
                <small class = "text-muted">Total Stock In</small>
                <h4 class = "mb-0">{{ $movementSummary['total_in'] ?? 0 }}</h4>
            </div>
        </div>
        <div class = "col-md-4">
            <div class = "card p-3">
                <small class="text-muted">Total Stock Out</small>
                <h4 class = "mb=0">{{ $movementSummary['total_out'] ?? 0 }}</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class = "card p-3">
                <small class = "text-muted">Net Change</small>
                <h4 small = "mb-0">{{ $movementSummary['net_change'] ?? 0 }}</h4>
            </div>
        </div>
    </div>

    {{-- Stock Movement Table --}}
    <h4>Stock Movements ({{ $startDate }} to {{ $endDate }})</h4>
    <table class = "table table-bordered table-striped mb-4">
        <thead>
            <tr>
                <th>Date</th>
                <th>Product</th>
                <th>Type</th>
                <th>Quantity</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movementSummary['transactions'] ?? [] as $tx)
            <tr>
                <td>{{ $tx->transaction_date }}</td>
                <td>{{ $tx->product->name ?? $tx->product->product_name ?? 'N/A' }}</td>
                <td>{{ $tx->type }}</td>
                <td>{{ $tx->quantity }}</td>
            </tr>
            @empty
            <tr>
                <td colspan = "4" class = "text-center text-muted">No stock transactions found for this period.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Low Stock Product Table --}}
    <h4> Low Stock Items</h4>
    <table class = "table table-bordered table-striped mb-4">
        <thead>
            <tr>
                <th>Product</th>
                <th>Current Stock</th>
                <th>Min. Stock Level</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lowStockProducts as $product)
            <tr>
                <td>{{ $product->name ?? $product->product_name ?? 'N/A '}}</td>
                <td>{{ $product->current_stock ?? 0 }}</td>
                <td>{{ $product->min_stock_level }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="text-center text-muted">No low stock items.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Expiring Batches Table --}}
    <h4>Expiring Batches (Next 30 Days)</h4>
    <table class = "table table-bordered table-striped">
        <thead>
            <tr>
                <th>Batch</th>
                <th>Product</th>
                <th>Remaining Qty</th>
                <th>Expiry Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($expiringBatches as $batch)
            <tr>
                <td>{{ $batch->batch_number ?? $batch->batch_code ?? $batch->id }}</td>
                <td>{{ $batch->product->name ?? $batch->product->product_name ?? 'N/A' }}</td>
                <td>{{ $batch->current_quantity }}</td>
                <td>{{ $batch->expiry_date }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center text-muted">No expiring batches.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection