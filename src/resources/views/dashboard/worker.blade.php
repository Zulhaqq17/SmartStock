@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp

<div class="mb-4">
    <h1 class="h3 mb-0">Hello, {{ auth()->user()->name }}</h1>
    <div class="text-muted">{{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}</div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small">Products to make today</div>
            <div class="fs-2 fw-bold">{{ $summary['plans'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small">Ingredients near limit (80%+)</div>
            <div class="fs-2 fw-bold text-warning">{{ $summary['near'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small">Quota reached</div>
            <div class="fs-2 fw-bold text-danger">{{ $summary['reached'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small">My entries today</div>
            <div class="fs-2 fw-bold">{{ $summary['my_takes'] }}</div>
        </div></div>
    </div>
</div>

@if ($list->isEmpty())
    <div class="alert alert-warning">
        No production quota has been set for today. Please ask the Manager to set one before taking stock.
    </div>
@else
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 mb-0">Today's quota</h2>
        <a href="{{ route('production.today') }}" class="btn btn-primary btn-sm">Go to Today's Quota</a>
    </div>

    <div class="row g-3 mb-4">
        @foreach ($list as $plan)
            @php $p = $progress[$plan->id]; @endphp
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>{{ $plan->recipe->recipe_name }}</strong>
                        <span class="small">Target: {{ $fmt($plan->target_quantity) }} {{ $plan->recipe->output_unit }}</span>
                    </div>
                    <div class="card-body">
                        <div class="small text-muted mb-1">Material taken</div>
                        <div class="progress mb-3" style="height:22px">
                            <div class="progress-bar {{ $p['hasOver'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ $p['overall'] }}%">{{ $p['overall'] }}%</div>
                        </div>
                        @foreach ($p['rows'] as $r)
                            @php $unit = $r['product']->unit_of_measure; @endphp
                            <div class="d-flex justify-content-between small">
                                <span>{{ $r['product']->product_name }}</span>
                                <span class="text-muted">{{ $fmt($r['used']) }} / {{ $fmt($r['allowed']) }} {{ $unit }}</span>
                            </div>
                            <div class="progress mb-2" style="height:8px">
                                <div class="progress-bar {{ $r['percent'] >= 100 ? 'bg-danger' : ($r['percent'] >= 80 ? 'bg-warning' : 'bg-success') }}"
                                     style="width: {{ min($r['percent'], 100) }}%"></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mb-4">
        <div class="card-header">Watch these ingredients</div>
        <div class="card-body">
            @forelse ($watch as $w)
                @php $r = $w['row']; $unit = $r['product']->unit_of_measure; @endphp
                <div class="d-flex justify-content-between align-items-center py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div>
                        <strong>{{ $r['product']->product_name }}</strong>
                        <span class="text-muted small">for {{ $w['plan']->recipe->recipe_name }}</span>
                    </div>
                    <div class="text-end">
                        @if ($r['remaining'] <= 0)
                            <span class="badge text-bg-danger">Quota reached</span>
                        @else
                            <span class="badge text-bg-warning">{{ $r['percent'] }}% used</span>
                            <span class="small text-muted ms-1">{{ $fmt($r['remaining']) }} {{ $unit }} left</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-muted">All ingredients are comfortably within today's quota.</div>
            @endforelse
        </div>
    </div>
@endif

<div class="card mb-4">
    <div class="card-header">My activity today</div>
    <div class="card-body table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0">
            <thead class="table-light"><tr><th>Time</th><th>Ingredient</th><th>Batch</th><th>Quantity</th></tr></thead>
            <tbody>
                @forelse ($mine as $t)
                    @php $unit = $t->batch?->product?->unit_of_measure; @endphp
                    <tr>
                        <td>{{ $t->transaction_date?->copy()->timezone('Asia/Kuala_Lumpur')->format('H:i') }}</td>
                        <td>{{ $t->batch?->product?->product_name }}</td>
                        <td>{{ $t->batch?->batch_number }}</td>
                        <td>
                            {{ $fmt($t->effective_qty) }} {{ $unit }}
                            @if (abs($t->effective_qty - abs((float) $t->quantity_changed)) > 0.004)
                                <span class="badge text-bg-warning">Corrected by Manager</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">You haven't taken any stock yet today.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
