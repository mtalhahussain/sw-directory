@extends('layouts.admin')

@section('title', 'Nytt företag')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Tillbaka
    </a>
    <h5 class="mb-0 fw-semibold">Skapa nytt företag</h5>
</div>

@include('admin.companies._form', [
    'company' => null,
    'action'  => route('admin.companies.store'),
    'method'  => 'POST',
])
@endsection
