@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Reports</h1>
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}" class="btn btn-outline-secondary btn-sm">
        &larr; Back
    </a>
</div>
<div class="alert alert-warning">TODO: Module 6: basic inventory report table with filters (and CSV export if time). $rows is passed from DashboardController.</div>
@endsection
