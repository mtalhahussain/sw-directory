@extends('layouts.admin')

@section('title', __('admin.edit_title', ['name' => $company->company_name]))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <div>
        <span class="text-muted small me-3">{{ $company->organization_number }}</span>
        <a href="{{ route('companies.show', $company->slug) }}" target="_blank"
           class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('admin.btn_view_public') }}
        </a>
    </div>
</div>

@include('admin.companies._form', [
    'company' => $company,
    'action'  => route('admin.companies.update', $company),
    'method'  => 'PUT',
])
@endsection
