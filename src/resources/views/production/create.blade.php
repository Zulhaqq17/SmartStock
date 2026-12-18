@extends('layouts.app')

@section('title', 'Set Quota')

@section('content')
<h1 class="h3 mb-3">Set daily quota</h1>
<div class="card shadow-sm"><div class="card-body">
    <form method="POST" action="{{ route('production_plans.store') }}">
        @csrf
        @include('production._form')
    </form>
</div></div>
@endsection
