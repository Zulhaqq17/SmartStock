@php
    $editing = isset($recipe);
    $rows = old('items', $editing
        ? $recipe->items->map(fn ($i) => ['product_id' => $i->product_id, 'quantity_required' => (float) $i->quantity_required])->all()
        : [['product_id' => '', 'quantity_required' => '']]);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="recipe_name" class="form-label">Recipe / product name <span class="text-danger">*</span></label>
        <input type="text" id="recipe_name" name="recipe_name" maxlength="150" value="{{ old('recipe_name', $recipe->recipe_name ?? '') }}"
               class="form-control @error('recipe_name') is-invalid @enderror" placeholder="e.g. White bread" required>
        @error('recipe_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label for="yield_quantity" class="form-label">Output Quantity per Batch <span class="text-danger">*</span></label>
        <input type="number" id="yield_quantity" name="yield_quantity" step="0.01" min="0.01" value="{{ old('yield_quantity', $editing ? (float) $recipe->yield_quantity : 1) }}"
               class="form-control @error('yield_quantity') is-invalid @enderror" required>
        @error('yield_quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    {{-- <div class="col-md-3">
        <label for="output_unit" class="form-label">Output unit <span class="text-danger">*</span></label>
        <input type="text" id="output_unit" name="output_unit" maxlength="30" value="{{ old('output_unit', $recipe->output_unit ?? '') }}"
               class="form-control @error('output_unit') is-invalid @enderror" placeholder="pcs, loaf, kg" required>
        @error('output_unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div> --}}

    <div class="col-md-3">
        <label for="output_unit" class="form-label">
            Output Unit <span class="text-danger">*</span>
        </label>

        <select id="output_unit" name="output_unit"
                class="form-select @error('output_unit') is-invalid @enderror"
                required>
            <option value="">-- Select Output Unit --</option>

            @foreach ([
                'pcs' => 'Pieces (pcs)',
                'loaf' => 'Loaf',
                'slice' => 'Slice',
                'roll' => 'Roll',
                'tray' => 'Tray',
                'cake' => 'Cake',
                'box' => 'Box',
                'pack' => 'Pack',
                'dozen' => 'Dozen',
                'kg' => 'Kilogram (kg)',
                'g' => 'Gram (g)',
                'litre' => 'Litre (L)',
                'ml' => 'Millilitre (ml)',
                'batch' => 'Batch',
                'portion' => 'Portion',
                'set' => 'Set',
            ] as $value => $label)
                <option value="{{ $value }}"
                    {{ old('output_unit', $recipe->output_unit ?? '') == $value ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>

        @error('output_unit')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>


    <div class="col-12">
        <label class="form-label">Ingredients for ONE run <span class="text-danger">*</span></label>
        @error('items') <div class="text-danger small mb-1">{{ $message }}</div> @enderror
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-2">
                <thead class="table-light"><tr><th>Ingredient (from Inventory)</th><th style="width:200px">Quantity</th><th style="width:1%"></th></tr></thead>
                <tbody id="item-rows">
                    @foreach ($rows as $i => $row)
                        <tr>
                            <td>
                                <select name="items[{{ $i }}][product_id]" class="form-select @error("items.$i.product_id") is-invalid @enderror" required>
                                    <option value="">Select ingredient</option>
                                    @foreach ($products as $p)
                                        <option value="{{ $p->id }}" @selected(($row['product_id'] ?? '') == $p->id)>{{ $p->product_name }} ({{ $p->unit_of_measure }})</option>
                                    @endforeach
                                </select>
                                @error("items.$i.product_id") <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0.01" name="items[{{ $i }}][quantity_required]" value="{{ $row['quantity_required'] ?? '' }}"
                                       class="form-control @error("items.$i.quantity_required") is-invalid @enderror" required>
                                @error("items.$i.quantity_required") <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" id="add-row" class="btn btn-sm btn-outline-primary">+ Add ingredient</button>
    </div>

    <div class="col-12">
        <label for="notes" class="form-label">Notes</label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="form-control">{{ old('notes', $recipe->notes ?? '') }}</textarea>
    </div>

    @if ($editing)
        <div class="col-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $recipe->is_active))>
                <label class="form-check-label" for="is_active">Active (inactive recipes cannot get new quotas)</label>
            </div>
        </div>
    @endif
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create recipe' }}</button>
    <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>

<template id="row-template">
    <tr>
        <td>
            <select name="items[__I__][product_id]" class="form-select" required>
                <option value="">Select ingredient</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}">{{ $p->product_name }} ({{ $p->unit_of_measure }})</option>
                @endforeach
            </select>
        </td>
        <td><input type="number" step="0.01" min="0.01" name="items[__I__][quantity_required]" class="form-control" required></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></td>
    </tr>
</template>

@push('scripts')
<script>
    (function () {
        const body = document.getElementById('item-rows');
        const tpl = document.getElementById('row-template').innerHTML;
        let next = body.querySelectorAll('tr').length + 100; // unique index, never reused

        document.getElementById('add-row').addEventListener('click', () => {
            body.insertAdjacentHTML('beforeend', tpl.replaceAll('__I__', next++));
        });
        body.addEventListener('click', (e) => {
            if (!e.target.classList.contains('remove-row')) return;
            if (body.querySelectorAll('tr').length > 1) e.target.closest('tr').remove();
        });
    })();
</script>
@endpush
