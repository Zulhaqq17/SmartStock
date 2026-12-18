@extends('layouts.app')

@section('title', 'Record Movement')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0">Record Stock Movement</h1>
    <a href="{{ route('stock_movement.index') }}" class="btn btn-outline-secondary">View History</a>
</div>

<form method="POST" action="{{ route('stock_movement.store') }}" class="card">
    @csrf

    <div class="card-body p-4">
        <h2 class="h5 mb-1">Movement Details</h2>
        <p class="text-muted mb-4">Select a product batch, movement type, and quantity to record a stock movement.</p>

        <div class="row g-4">
            <div class="col-md-6">
                <label for="batch_id" class="form-label">Product / Batch</label>
                <select name="batch_id" id="batch_id" class="form-select" required>
                    <option value="">Select product and batch</option>
                    @foreach ($batches as $batch)
                        @php $expired = $batch->expiry_date && $batch->expiry_date->lt(today()); @endphp
                        <option value="{{ $batch->id }}" data-expired="{{ $expired ? 1 : 0 }}" @selected(old('batch_id') == $batch->id)>
                            {{ $batch->product?->product_name }} — {{ $batch->batch_number }}
                            (Available: {{ number_format((float) $batch->current_quantity, 2) }} {{ $batch->product?->unit_of_measure }})
                            @if ($expired) [EXPIRED] @endif
                        </option>
                    @endforeach
                </select>
                <div class="form-text" id="batch-help">Expired batches are excluded.</div>
            </div>

            <div class="col-md-6">
                <label for="type" class="form-label">Movement Type</label>
                <select name="type" id="type" class="form-select" required>
                    <option value="used" @selected(old('type', 'used') === 'used')>Stock Out (Used in production)</option>
                    <option value="received" @selected(old('type') === 'received')>Stock In (Received)</option>
                    <option value="adjustment" @selected(old('type') === 'adjustment')>Stock Adjustment (+ / -)</option>
                    <option value="wastage" @selected(old('type') === 'wastage')>Wastage (spoiled, damaged, expired...)</option>
                </select>
                <div class="form-text">Choose how the stock quantity should change.</div>
            </div>

            <div class="col-md-6 d-none" id="waste-reason-box">
                <label for="waste_reason" class="form-label">Wastage reason <span class="text-danger">*</span></label>
                <select name="waste_reason" id="waste_reason" class="form-select @error('waste_reason') is-invalid @enderror">
                    <option value="">Select reason</option>
                    @foreach ($wasteReasons as $reason)
                        <option value="{{ $reason }}" @selected(old('waste_reason') === $reason)>{{ $reason }}</option>
                    @endforeach
                </select>
                @error('waste_reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Wastage is subtracted from stock. Enter a positive quantity. It does not count toward any production quota.</div>
            </div>

            <div class="col-md-6">
                <label for="quantity" class="form-label">Quantity</label>
                <input type="number" step="0.01" name="quantity" id="quantity" class="form-control"
                       value="{{ old('quantity') }}" placeholder="Example: 10" required>
                <div class="form-text">Use a positive amount for Stock In/Out and Wastage. For Adjustment, use a negative amount to subtract.</div>
            </div>

            <div class="col-md-6">
                <label for="remarks" class="form-label">Remarks <span id="remarks-optional">(optional)</span></label>
                <textarea name="remarks" id="remarks" class="form-control" rows="3" maxlength="1000"
                          placeholder="Add a reason or note for this movement">{{ old('remarks') }}</textarea>
            </div>
        </div>

        <div class="border-top mt-4 pt-3 d-flex justify-content-end gap-2">
            <a href="{{ route('stock_movement.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Movement</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    (function () {
        const type = document.getElementById('type');
        const batch = document.getElementById('batch_id');
        const reasonBox = document.getElementById('waste-reason-box');
        const reason = document.getElementById('waste_reason');
        const help = document.getElementById('batch-help');

        function sync() {
            const wastage = type.value === 'wastage';

            reasonBox.classList.toggle('d-none', !wastage);
            reason.required = wastage;
            help.textContent = wastage
                ? 'Expired batches with remaining stock can be written off here.'
                : 'Expired batches are excluded.';

            // expired batches are selectable only for wastage
            Array.from(batch.options).forEach(function (opt) {
                if (opt.dataset.expired === '1') {
                    opt.hidden = !wastage;
                    opt.disabled = !wastage;
                }
            });
            if (batch.selectedOptions[0] && batch.selectedOptions[0].disabled) {
                batch.value = '';
            }
        }

        type.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
