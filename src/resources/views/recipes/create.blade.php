@extends('layouts.app')

@section('title', 'Add Recipe')

@section('content')
<h1 class="h3 mb-3">Add recipe</h1>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('recipes.store') }}">
        @csrf
        @include('recipes._form')
    </form>
</div></div>
@endsection
