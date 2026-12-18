@extends('layouts.app')

@section('title', 'Edit Recipe')

@section('content')
<h1 class="h3 mb-3">Edit recipe</h1>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('recipes.update', $recipe) }}">
        @csrf @method('PUT')
        @include('recipes._form')
    </form>
</div></div>
@endsection
