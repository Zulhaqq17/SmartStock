@extends('layouts.app')

@section('title', "Today's Quota")

@section('content')
@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0">Today's production quota</h1>
        <div class="text-muted">{{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}</div>
    </div>
</div>

@forelse ($list as $plan)
    @php $p = $progress[$plan->id]; @endphp
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>{{ $plan->recipe->recipe_name }}</strong>
            <span>Target: {{ $fmt($plan->target_quantity) }} {{ $plan->recipe->output_unit }}</span>
        </div>
        <div class="card-body">
            @if ($plan->notes)<div class="alert alert-info py-2">{{ $plan->notes }}</div>@endif

            <div class="progress mb-3" style="height:22px">
                <div class="progress-bar {{ $p['hasOver'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ $p['overall'] }}%">{{ $p['overall'] }}%</div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Ingredient</th><th>Allowed</th><th>Taken</th><th>Left</th><th style="min-width:130px">Progress</th><th style="min-width:260px">Take stock</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($p['rows'] as $r)
                            @php $unit = $r['product']->unit_of_measure; @endphp
                            <tr>
                                <td>{{ $r['product']->product_name }}</td>
                                <td>{{ $fmt($r['allowed']) }} {{ $unit }}</td>
                                <td>{{ $fmt($r['used']) }} {{ $unit }}</td>
                                <td>{{ $fmt($r['remaining']) }} {{ $unit }}</td>
                                <td>
                                    <div class="progress" style="height:16px">
                                        <div class="progress-bar {{ $r['over'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ min($r['percent'], 100) }}%">{{ $r['percent'] }}%</div>
                                    </div>
                                </td>
                                <td>
                                    @if ($r['remaining'] <= 0)
                                        <span class="badge text-bg-danger">Quota reached</span>
                                    @else
                                        <form method="POST" action="{{ route('production.use') }}" class="d-flex gap-2"
                                              onsubmit="return confirm('Take ' + this.quantity.value + ' {{ $unit }} of {{ addslashes($r['product']->product_name) }}?')">
                                            @csrf
                                            <input type="hidden" name="production_plan_id" value="{{ $plan->id }}">
                                            <input type="hidden" name="product_id" value="{{ $r['product']->id }}">
                                            <input type="number" name="quantity" step="0.01" min="0.01" max="{{ $r['remaining'] }}"
                                                   class="form-control" placeholder="Qty ({{ $unit }})" required>
                                            <button class="btn btn-primary text-nowrap">Take</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="small text-muted mt-2">The system automatically takes from the batch that expires first.</div>
        </div>
    </div>
@empty
    <div class="alert alert-warning">No production quota has been set for today. Please ask the Manager to set one before taking stock.</div>
@endforelse

@if ($recent->isNotEmpty())
    <h2 class="h5">Recent stock taken today</h2>
    <div class="table-responsive">
        <table class="table table-sm table-bordered bg-white">
            <thead class="table-light"><tr><th>Time</th><th>Ingredient</th><th>Batch</th><th>Quantity</th><th>By</th></tr></thead>
            <tbody>
                @foreach ($recent as $t)
                    <tr>
                        <td>{{ $t->transaction_date?->copy()->timezone('Asia/Kuala_Lumpur')->format('H:i') }}</td>
                        <td>{{ $t->batch?->product?->product_name }}</td>
                        <td>{{ $t->batch?->batch_number }}</td>
                        <td class="{{ (float) $t->quantity_changed < 0 ? 'text-danger' : 'text-success' }}">
                            {{ $fmt($t->quantity_changed) }} {{ $t->batch?->product?->unit_of_measure }}
                            @if ($t->transaction_type === 'correction') <span class="badge text-bg-light border">Corrected by Manager</span> @endif
                        </td>
                        <td>{{ $t->user?->name }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
