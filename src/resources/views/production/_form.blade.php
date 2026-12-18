@php $editing = isset($plan); @endphp

@if (session('shortages'))
    <div class="alert alert-warning">
        <strong>Not enough usable stock for this quota:</strong>
        <ul class="mb-2 mt-1">
            @foreach (session('shortages') as $s)
                <li>
                    {{ $s['name'] }}: need {{ rtrim(rtrim(number_format($s['needed'], 2), '0'), '.') }} {{ $s['unit'] }},
                    available {{ rtrim(rtrim(number_format($s['available'], 2), '0'), '.') }} {{ $s['unit'] }}
                    (<strong>short {{ rtrim(rtrim(number_format($s['short'], 2), '0'), '.') }}</strong>)
                </li>
            @endforeach
        </ul>
        <div class="small mb-2">Available stock excludes expired batches and stock already reserved by other quotas that day. Ask Warehouse to order more, lower the target, or save anyway if stock is arriving.</div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="confirm_shortage" name="confirm_shortage" value="1">
            <label class="form-check-label" for="confirm_shortage">Save anyway (stock is on its way)</label>
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-md-5">
        <label class="form-label">Product to produce <span class="text-danger">*</span></label>
        @if ($editing)
            <input type="text" class="form-control" value="{{ $plan->recipe->recipe_name }}" disabled>
        @else
            <select name="recipe_id" class="form-select @error('recipe_id') is-invalid @enderror" required>
                <option value="">Select recipe</option>
                @foreach ($recipes as $recipe)
                    <option value="{{ $recipe->id }}" @selected(old('recipe_id') == $recipe->id)>{{ $recipe->recipe_name }} ({{ $recipe->output_unit }})</option>
                @endforeach
            </select>
            @error('recipe_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @endif
    </div>

    <div class="col-md-3">
        <label class="form-label">Date <span class="text-danger">*</span></label>
        @if ($editing)
            <input type="text" class="form-control" value="{{ $plan->plan_date->format('d M Y') }}" disabled>
        @else
            <input type="date" name="plan_date" min="{{ today()->toDateString() }}" value="{{ old('plan_date', today()->toDateString()) }}"
                   class="form-control @error('plan_date') is-invalid @enderror" required>
            @error('plan_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @endif
    </div>

    <div class="col-md-4">
        <label class="form-label">Target quantity{{ $editing ? ' ('.$plan->recipe->output_unit.')' : '' }} <span class="text-danger">*</span></label>
        <input type="number" name="target_quantity" step="0.01" min="0.01"
               value="{{ old('target_quantity', $editing ? (float) $plan->target_quantity : '') }}"
               class="form-control @error('target_quantity') is-invalid @enderror" required>
        @error('target_quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="2" maxlength="500" class="form-control">{{ old('notes', $plan->notes ?? '') }}</textarea>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Set quota' }}</button>
    <a href="{{ route('production_plans.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
