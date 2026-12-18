@extends('layouts.app')

@section('title', 'Quota: '.$plan->recipe->recipe_name)

@section('content')
@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $plan->recipe->recipe_name }}</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('production_plans.index', ['date' => $plan->plan_date->toDateString()]) }}" class="btn btn-outline-secondary">Back</a>
        @if (! $plan->plan_date->lt(today()))
            <a href="{{ route('production_plans.edit', $plan) }}" class="btn btn-primary">Edit</a>
        @endif
        <form method="POST" action="{{ route('production_plans.destroy', $plan) }}" onsubmit="return confirm('Delete this quota?')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger">Delete</button>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <dl class="row mb-3">
            <dt class="col-sm-3">Date</dt><dd class="col-sm-9">{{ $plan->plan_date->format('l, d M Y') }}</dd>
            <dt class="col-sm-3">Target</dt><dd class="col-sm-9">{{ $fmt($plan->target_quantity) }} {{ $plan->recipe->output_unit }}</dd>
            <dt class="col-sm-3">Set by</dt><dd class="col-sm-9">{{ $plan->creator?->name }}</dd>
            @if ($plan->notes)<dt class="col-sm-3">Notes</dt><dd class="col-sm-9">{{ $plan->notes }}</dd>@endif
        </dl>
        <div class="fw-semibold mb-1">Overall material used</div>
        <div class="progress" style="height:24px">
            <div class="progress-bar {{ $progress['hasOver'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ $progress['overall'] }}%">{{ $progress['overall'] }}%</div>
        </div>
    </div>
</div>

<h2 class="h5">Allowed ingredients</h2>
<div class="table-responsive">
    <table class="table table-bordered align-middle bg-white">
        <thead class="table-light">
            <tr><th>Ingredient</th><th>Allowed</th><th>Used</th><th>Remaining</th><th style="min-width:160px">Progress</th><th>In stock</th></tr>
        </thead>
        <tbody>
            @foreach ($progress['rows'] as $r)
                @php $unit = $r['product']->unit_of_measure; $short = $r['available'] < $r['remaining']; @endphp
                <tr class="{{ $r['over'] ? 'table-danger' : '' }}">
                    <td>{{ $r['product']->product_name }}</td>
                    <td>{{ $fmt($r['allowed']) }} {{ $unit }}</td>
                    <td>{{ $fmt($r['used']) }} {{ $unit }}</td>
                    <td>{{ $fmt($r['remaining']) }} {{ $unit }}</td>
                    <td>
                        <div class="progress" style="height:18px">
                            <div class="progress-bar {{ $r['over'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ min($r['percent'], 100) }}%">{{ $r['percent'] }}%</div>
                        </div>
                    </td>
                    <td>
                        {{ $fmt($r['available']) }} {{ $unit }}
                        @if ($short) <span class="badge text-bg-warning">Not enough</span> @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="small text-muted">"Not enough" means current stock is less than what is still allowed. Allowed amounts are saved when the quota is created, so later recipe edits do not change them.</p>
@endsection
