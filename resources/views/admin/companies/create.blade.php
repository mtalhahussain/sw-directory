@extends('layouts.admin')

@section('title', __('admin.create_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">{{ __('admin.create_heading') }}</h5>
</div>

@include('admin.companies._form', [
    'company' => null,
    'action'  => route('admin.companies.store'),
    'method'  => 'POST',
])
@endsection
