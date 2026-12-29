@extends('layouts.app')

@section('title', 'Recipes')

@section('content')
@php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Recipes</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('production_plans.index') }}" class="btn btn-outline-secondary">Daily quota</a>
        <a href="{{ route('recipes.create') }}" class="btn btn-primary">Add recipe</a>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-striped table-bordered align-middle bg-white">
        <thead class="table-light">
            <tr><th>Recipe</th><th>Output Quantity per Batch</th><th>Ingredients</th><th>Status</th><th style="width:1%">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($recipes as $recipe)
                <tr>
                    <td>{{ $recipe->recipe_name }}</td>
                    <td>{{ $fmt($recipe->yield_quantity) }} {{ $recipe->output_unit }}</td>
                    <td>{{ $recipe->items_count }}</td>
                    <td><span class="badge {{ $recipe->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $recipe->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('recipes.edit', $recipe) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" class="d-inline"
                              onsubmit="return confirm('Delete {{ addslashes($recipe->recipe_name) }}? If it was already used in a quota it will be deactivated instead.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">No recipes yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
