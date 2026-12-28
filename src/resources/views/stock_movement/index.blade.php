
@extends('layouts.app')

@section('title', 'Stock Movements')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Stock Movements</h1>

    @if (auth()->user()->hasRole(\App\Models\Role::MANAGER, \App\Models\Role::WAREHOUSE))
        <a href="{{ route('stock_movement.create') }}" class="btn btn-primary">
            + New Movement
        </a>
    @endif
</div>

@if ($wasteToday->isNotEmpty())
    <div class="alert alert-warning">
        <strong>Wastage recorded today:</strong>
        @foreach ($wasteToday as $w)
            {{ $w->product_name }} {{ rtrim(rtrim(number_format((float) $w->qty, 2), '0'), '.') }} {{ $w->unit_of_measure }}@if (! $loop->last), @endif
        @endforeach
        <a href="{{ route('stock_movement.index', ['type' => 'wastage']) }}" class="alert-link ms-2">View details</a>
    </div>
@endif

@php
    $today = now('Asia/Kuala_Lumpur')->toDateString();
    $last7Days = now('Asia/Kuala_Lumpur')->subDays(6)->toDateString();
    $last30Days = now('Asia/Kuala_Lumpur')->subDays(29)->toDateString();

    $baseFilters = request()->only('product_id', 'batch_id', 'type');

    $from = request('date_from');
    $to = request('date_to');
@endphp

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">

    <span class="text-muted small me-2">
        Quick Date Filters:
    </span>

    <a href="{{ route('stock_movement.index', array_merge($baseFilters, ['date_from' => $today, 'date_to' => $today])) }}"
       class="btn btn-sm {{ $from === $today && $to === $today ? 'btn-primary' : 'btn-outline-primary' }}">
        Today
    </a>

    <a href="{{ route('stock_movement.index', array_merge($baseFilters, ['date_from' => $last7Days, 'date_to' => $today])) }}"
       class="btn btn-sm {{ $from === $last7Days && $to === $today ? 'btn-primary' : 'btn-outline-primary' }}">
        Last 7 Days
    </a>

    <a href="{{ route('stock_movement.index', array_merge($baseFilters, ['date_from' => $last30Days, 'date_to' => $today])) }}"
       class="btn btn-sm {{ $from === $last30Days && $to === $today ? 'btn-primary' : 'btn-outline-primary' }}">
        Last 30 Days
    </a>

    <a href="{{ route('stock_movement.index', $baseFilters) }}"
       class="btn btn-sm {{ ! $from && ! $to ? 'btn-secondary' : 'btn-outline-secondary' }}">
        All
    </a>

</div>

<form method="GET"
      action="{{ route('stock_movement.index') }}"
      class="card card-body mb-3">

    <div class="row g-2 align-items-end">

        <div class="col-md-3">
            <label class="form-label" for="product_id">
                Product
            </label>

            <select id="product_id"
                    name="product_id"
                    class="form-select">

                <option value="">All products</option>

                @foreach ($products as $product)
                    <option value="{{ $product->id }}"
                        @selected(request('product_id') == $product->id)>
                        {{ $product->product_name }}
                    </option>
                @endforeach

            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label" for="type">
                Type
            </label>

            <select id="type"
                    name="type"
                    class="form-select">

                <option value="">All types</option>

                <option value="received"
                    @selected(request('type') === 'received')>
                    Received
                </option>

                <option value="used"
                    @selected(request('type') === 'used')>
                    Used
                </option>

                <option value="adjustment"
                    @selected(request('type') === 'adjustment')>
                    Adjustment
                </option>

                <option value="wastage"
                    @selected(request('type') === 'wastage')>
                    Wastage
                </option>

                <option value="correction"
                    @selected(request('type') === 'correction')>
                    Correction
                </option>

            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label" for="date_from">
                From
            </label>

            <input id="date_from"
                   name="date_from"
                   type="date"
                   class="form-control"
                   value="{{ request('date_from') }}">
        </div>

        <div class="col-md-2">
            <label class="form-label" for="date_to">
                To
            </label>

            <input id="date_to"
                   name="date_to"
                   type="date"
                   class="form-control"
                   value="{{ request('date_to') }}">
        </div>

        <div class="col-md-3">

            <button type="submit"
                    class="btn btn-primary">
                Filter
            </button>

            <a href="{{ route('stock_movement.index') }}"
               class="btn btn-outline-secondary">
                Clear
            </a>

        </div>

    </div>

</form>

<div class="card">

    <div class="card-body table-responsive">

        <table class="table table-striped table-hover align-middle mb-0">

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Batch</th>
                    <th>Type</th>
                    <th>Quantity change</th>
                    <th>Recorded by</th>
                    <th>Remarks</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($transactions as $transaction)

                    <tr>

                        <td>
                            {{ $transaction->transaction_date?->copy()->timezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i') }}
                        </td>

                        <td>
                            {{ $transaction->batch?->product?->product_name }}
                        </td>

                        <td>
                            {{ $transaction->batch?->batch_number }}
                        </td>

                        <td>
                            {{ ucfirst($transaction->transaction_type) }}
                            @if ($transaction->production_plan_id)
                                <span class="badge text-bg-light border">Quota</span>
                            @endif
                        </td>

                        <td class="{{ (float) $transaction->quantity_changed < 0 ? 'text-danger' : 'text-success' }}">

                            {{ (float) $transaction->quantity_changed > 0 ? '+' : '' }}{{ number_format((float) $transaction->quantity_changed, 2) }}

                            {{ $transaction->batch?->product?->unit_of_measure }}

                        </td>

                        <td>
                            {{ $transaction->user?->name }}
                        </td>

                        <td>
                            @if ($transaction->waste_reason)
                                <span class="badge text-bg-warning">{{ $transaction->waste_reason }}</span>
                            @endif
                            {{ $transaction->remarks ?? ($transaction->waste_reason ? '' : '—') }}
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7"
                            class="text-center text-muted py-4">
                            No stock movements found for the selected filters.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

<p class="text-muted small mt-2">
    Showing up to 100 most recent matching transactions.
</p>

@endsection
