@extends('layouts.app')

@section('title', 'Edit Quota')

@section('content')
<h1 class="h3 mb-3">Edit quota</h1>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('production_plans.update', $plan) }}">
        @csrf @method('PUT')
        @include('production._form')
    </form>
</div></div>
@endsection
