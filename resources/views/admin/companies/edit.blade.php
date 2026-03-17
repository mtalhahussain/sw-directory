@extends('layouts.admin')

@section('title', 'Redigera: ' . $company->company_name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Tillbaka
    </a>
    <div>
        <span class="text-muted small me-3">{{ $company->org_number }}</span>
        <a href="{{ route('companies.show', $company->slug) }}" target="_blank"
           class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-box-arrow-up-right me-1"></i>Visa publik sida
        </a>
    </div>
</div>

@include('admin.companies._form', [
    'company' => $company,
    'action'  => route('admin.companies.update', $company),
    'method'  => 'PUT',
])
@endsection
