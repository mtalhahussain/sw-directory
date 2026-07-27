@extends('layouts.admin')

@section('title', __('admin.socials_edit_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.socials_edit_heading') }}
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

<form method="POST" action="{{ route('admin.companies.socials.update', $company) }}">
    @csrf
    @method('PUT')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-share me-2 text-primary"></i>{{ __('admin.section_socials') }}
        </div>
        <div class="card-body">
            @php
                $icons = ['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'linkedin' => 'bi-linkedin', 'google' => 'bi-google'];
            @endphp
            @foreach($socials as $platform)
            <div class="row g-3 align-items-center mb-2">
                <div class="col-md-2">
                    <i class="bi {{ $icons[$platform] }} me-1"></i>{{ __('admin.socials_platform_' . $platform) }}
                </div>
                <div class="col-md-10">
                    <input type="url" name="urls[{{ $platform }}]" class="form-control"
                           placeholder="https://{{ $platform }}.com/…"
                           value="{{ old("urls.$platform", $existingSocials[$platform]->url ?? '') }}">
                </div>
            </div>
            @endforeach
        </div>
    </div>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
