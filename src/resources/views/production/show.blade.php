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

<h2 class="h5 mt-4">Stock taken against this quota</h2>
<div class="table-responsive">
    <table class="table table-bordered align-middle bg-white">
        <thead class="table-light">
            <tr><th>Time</th><th>Ingredient</th><th>Batch</th><th>Taken by</th><th>Recorded</th><th>Actual</th><th style="width:1%"></th></tr>
        </thead>
        <tbody>
            @forelse ($entries as $t)
                @php $unit = $t->batch?->product?->unit_of_measure; @endphp
                <tr>
                    <td>{{ $t->transaction_date?->copy()->timezone('Asia/Kuala_Lumpur')->format('d M H:i') }}</td>
                    <td>{{ $t->batch?->product?->product_name }}</td>
                    <td>{{ $t->batch?->batch_number }}</td>
                    <td>{{ $t->user?->name }}</td>
                    <td>{{ $fmt(abs((float) $t->quantity_changed)) }} {{ $unit }}</td>
                    <td>
                        {{ $fmt($t->effective_qty) }} {{ $unit }}
                        @if ($t->correction_rows->isNotEmpty())
                            <span class="badge text-bg-warning">Corrected</span>
                            @foreach ($t->correction_rows as $c)
                                <div class="small text-muted">
                                    {{ $c->user?->name }}: {{ (float) $c->quantity_changed > 0 ? '+' : '' }}{{ $fmt($c->quantity_changed) }} {{ $unit }} ({{ $c->remarks }})
                                </div>
                            @endforeach
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                data-bs-toggle="modal" data-bs-target="#correctModal"
                                data-action="{{ route('production_plans.correct', [$plan, $t]) }}"
                                data-effective="{{ $t->effective_qty }}"
                                data-label="{{ $t->batch?->product?->product_name }}, batch {{ $t->batch?->batch_number }} ({{ $unit }})">
                            Correct
                        </button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">Nothing has been taken yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="small text-muted">Corrections never overwrite the original entry. They add a linked record with your reason, and the batch stock and quota percentage are adjusted.</p>

<div class="modal fade" id="correctModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" id="correctForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Correct taken quantity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3" id="correctLabel"></p>
                <div class="mb-3">
                    <label for="actual_quantity" class="form-label">Real quantity taken <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="actual_quantity" id="actual_quantity" class="form-control" required>
                    <div class="form-text">Enter what was really taken. If it is lower, the difference returns to the same batch.</div>
                </div>
                <div class="mb-0">
                    <label for="correct_reason" class="form-label">Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" id="correct_reason" rows="2" maxlength="500" class="form-control" required
                              placeholder="e.g. Worker keyed 10 kg but only took 8 kg"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save correction</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('correctModal').addEventListener('show.bs.modal', function (e) {
        const b = e.relatedTarget;
        document.getElementById('correctForm').action = b.dataset.action;
        document.getElementById('correctLabel').textContent = b.dataset.label;
        document.getElementById('actual_quantity').value = b.dataset.effective;
        document.getElementById('correct_reason').value = '';
    });
</script>
@endpush
@endsection
