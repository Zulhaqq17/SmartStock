@extends('layouts.app')

@section('title', 'Alerts')

@section('content')
@php
    $badge = [
        'expired' => 'text-bg-danger',
        'near_expiry' => 'text-bg-warning',
        'low_stock' => 'text-bg-info',
        'predicted_spoilage' => 'text-bg-secondary',
        'reorder_suggested' => 'text-bg-primary',
    ];
    $label = [
        'expired' => 'Expired',
        'near_expiry' => 'Near expiry',
        'low_stock' => 'Low stock',
        'predicted_spoilage' => 'Predicted spoilage',
        'reorder_suggested' => 'Reorder suggested',
    ];
    $priorityMeta = [
        'expired' => ['label' => 'P1 · Critical', 'badge' => 'text-bg-danger'],
        'near_expiry' => ['label' => 'P2 · High', 'badge' => 'text-bg-warning'],
        'low_stock' => ['label' => 'P3 · Medium', 'badge' => 'text-bg-info'],
        'predicted_spoilage' => ['label' => 'P4 · AI Warning', 'badge' => 'text-bg-secondary'],
        'reorder_suggested' => ['label' => 'P5 · AI Info', 'badge' => 'text-bg-primary'],
    ];
    $sortLabels = [
        'priority' => 'Priority',
        'expiry' => 'Earliest expiry',
        'newest' => 'Newest',
    ];
    $aiTypes = ['predicted_spoilage', 'reorder_suggested'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Alerts</h1>
    <form method="POST" action="{{ route('alerts.run') }}">
        @csrf
        <button type="submit" class="btn btn-primary">Run check</button>
    </form>
</div>

{{-- Overall alert summary --}}
<div class="row g-2 mb-4">
    <div class="col-6 col-md-4 col-lg-2">
        <a href="{{ route('alerts.index', ['sort' => $selectedSort]) }}" class="text-decoration-none">
            <div class="card h-100 {{ $selectedType === null ? 'border-dark border-2' : '' }}">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Overall Open</div>
                    <div class="fs-4 fw-bold text-dark">{{ $summary['total'] }}</div>
                </div>
            </div>
        </a>
    </div>
    @foreach ($label as $typeKey => $typeLabel)
        <div class="col-6 col-md-4 col-lg-2">
            <a href="{{ route('alerts.index', ['type' => $typeKey, 'sort' => $selectedSort]) }}" class="text-decoration-none">
                <div class="card h-100 {{ $selectedType === $typeKey ? 'border-primary border-2' : '' }}">
                    <div class="card-body py-2 px-3">
                        <div class="text-muted small text-truncate">{{ $typeLabel }}</div>
                        <div class="d-flex align-items-center justify-content-between mt-1">
                            <span class="fs-4 fw-bold text-dark">{{ $summary['by_type'][$typeKey] ?? 0 }}</span>
                            <span class="badge {{ $badge[$typeKey] }}">&nbsp;</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

{{-- Type filter & sort controls --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group flex-wrap" role="group" aria-label="Filter alerts by type">
        <a href="{{ route('alerts.index', ['sort' => $selectedSort]) }}"
           class="btn btn-sm {{ $selectedType === null ? 'btn-dark' : 'btn-outline-dark' }}">
            All ({{ $summary['total'] }})
        </a>
        @foreach ($label as $typeKey => $typeLabel)
            <a href="{{ route('alerts.index', ['type' => $typeKey, 'sort' => $selectedSort]) }}"
               class="btn btn-sm {{ $selectedType === $typeKey ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $typeLabel }} ({{ $summary['by_type'][$typeKey] ?? 0 }})
            </a>
        @endforeach
    </div>

    <div class="btn-group" role="group" aria-label="Sort alerts">
        @foreach ($sortLabels as $sortKey => $sortLabel)
            <a href="{{ route('alerts.index', array_filter(['type' => $selectedType, 'sort' => $sortKey])) }}"
               class="btn btn-sm {{ $selectedSort === $sortKey ? 'btn-secondary' : 'btn-outline-secondary' }}">
                Sort: {{ $sortLabel }}
            </a>
        @endforeach
    </div>
</div>

<div class="table-responsive mb-4">
    <table class="table table-bordered bg-white align-middle">
        <thead class="table-light">
            <tr><th>Priority</th><th>Type</th><th>Product</th><th>Batch</th><th>Message</th><th>Raised</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($alerts as $alert)
                @php $prio = $priorityMeta[$alert->alert_type] ?? ['label' => 'Normal', 'badge' => 'text-bg-light']; @endphp
                <tr>
                    <td>
                        <span class="badge {{ $prio['badge'] }}">{{ $prio['label'] }}</span>
                    </td>
                    <td>
                        <span class="badge {{ $badge[$alert->alert_type] ?? 'text-bg-light' }}">{{ $label[$alert->alert_type] ?? $alert->alert_type }}</span>
                        @if (in_array($alert->alert_type, $aiTypes))
                            <span class="badge text-bg-dark">AI</span>
                        @endif
                    </td>
                    <td>{{ $alert->product->product_name }}</td>
                    <td>{{ $alert->batch->batch_number ?? '-' }}</td>
                    <td>{{ $alert->message }}</td>
                    <td>{{ $alert->created_at->diffForHumans() }}</td>
                    <td>
                        <form method="POST" action="{{ route('alerts.resolve', $alert) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Mark resolved</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">No open alerts{{ $selectedType ? ' for this type' : '' }}. Press "Run check".</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<h2 class="h5">AI demand forecast <span class="badge text-bg-dark">AI</span></h2>
<p class="text-muted small">
    Next 7 days, per product. Model: exponential smoothing with a day-of-week pattern, tested on the last 7 days of usage.
    Confidence is the accuracy of that test.
</p>

<div class="table-responsive">
    <table class="table table-bordered bg-white">
        <thead class="table-light">
            <tr>
                <th>Product</th><th>Expected demand</th><th>Predicted spoilage</th>
                <th>Suggested reorder</th><th>Confidence</th><th>Generated</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($forecasts as $f)
                <tr>
                    <td>{{ $f->product->product_name }}</td>
                    <td>{{ $f->predicted_demand_qty }} {{ $f->product->unit_of_measure }}</td>
                    <td>{{ $f->predicted_spoilage_qty }} {{ $f->product->unit_of_measure }}</td>
                    <td>{{ $f->recommended_reorder_qty }} {{ $f->product->unit_of_measure }}</td>
                    <td>{{ $f->confidence_score !== null ? $f->confidence_score.'%' : '-' }}</td>
                    <td>{{ $f->generated_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">
                    No forecasts yet. Make sure the forecast service is running and usage history exists, then press "Run check".
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
