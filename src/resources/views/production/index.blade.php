@extends('layouts.app')

@section('title', 'Daily Quota')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Daily production quota</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary">Recipes</a>
        <a href="{{ route('production_plans.create') }}" class="btn btn-primary">Set quota</a>
    </div>
</div>

<form method="GET" action="{{ route('production_plans.index') }}" class="row g-2 mb-3">
    <div class="col-8 col-md-3"><input type="date" name="date" value="{{ $date->toDateString() }}" class="form-control"></div>
    <div class="col-4 col-md-2 d-flex gap-2">
        <button class="btn btn-primary">Show</button>
        <a href="{{ route('production_plans.index') }}" class="btn btn-outline-secondary">Today</a>
    </div>
</form>

<p class="text-muted">Showing quotas for <strong>{{ $date->format('l, d M Y') }}</strong></p>

<div class="table-responsive">
    <table class="table table-bordered align-middle bg-white">
        <thead class="table-light">
            <tr><th>Product</th><th>Target</th><th style="min-width:200px">Material used</th><th>Set by</th><th style="width:1%">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($list as $plan)
                @php $p = $progress[$plan->id]; @endphp
                <tr>
                    <td><a href="{{ route('production_plans.show', $plan) }}">{{ $plan->recipe->recipe_name }}</a></td>
                    <td>{{ rtrim(rtrim(number_format((float) $plan->target_quantity, 2), '0'), '.') }} {{ $plan->recipe->output_unit }}</td>
                    <td>
                        <div class="progress" style="height:20px">
                            <div class="progress-bar {{ $p['hasOver'] ? 'bg-danger' : 'bg-success' }}" style="width: {{ $p['overall'] }}%">{{ $p['overall'] }}%</div>
                        </div>
                        @if ($p['hasOver']) <div class="small text-danger">Some ingredient is over quota</div> @endif
                    </td>
                    <td>{{ $plan->creator?->name }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('production_plans.show', $plan) }}" class="btn btn-sm btn-outline-primary">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">No quota set for this date.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
