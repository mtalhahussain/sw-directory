@extends('layouts.admin')

@section('title', __('admin.cert_add_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.cert_add_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.certifications.store', $company) }}">
    @csrf
    @php $certification = new \App\Models\CompanyCertification(); @endphp
    @include('admin.companies.certifications._form')
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
