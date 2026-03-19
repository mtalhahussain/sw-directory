@extends('layouts.admin')

@section('title', __('profile.page_title'))

@push('styles')
<style>
    .profile-avatar {
        width: 88px; height: 88px;
        border-radius: 50%;
        background: linear-gradient(135deg, #005B9A 0%, #0077c8 100%);
        display: flex; align-items: center; justify-content: center;
        font-size: 2.2rem; color: #fff; font-weight: 700;
        flex-shrink: 0;
    }
    .section-divider {
        border: none; border-top: 1px solid #e9ecef; margin: 1.75rem 0;
    }
    .field-label { font-size: .8rem; font-weight: 600; color: #6c757d; text-transform: uppercase; letter-spacing: .05em; }
    .field-value { font-size: 1rem; color: #1e2a3a; font-weight: 500; }
</style>
@endpush

@section('content')

<div class="d-flex align-items-center gap-2 mb-4">
    <a href="{{ route('admin.dashboard') }}" class="text-muted text-decoration-none small">
        <i class="bi bi-speedometer2 me-1"></i>{{ __('layout.admin_dashboard') }}
    </a>
    <i class="bi bi-chevron-right text-muted" style="font-size:.7rem"></i>
    <span class="small fw-semibold">{{ __('profile.page_title') }}</span>
</div>

<div class="row g-4">

    {{-- ── Left: Identity card ─────────────────────────────────────────── --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm text-center p-4">
            <div class="d-flex justify-content-center mb-3">
                <div class="profile-avatar">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            </div>
            <h5 class="fw-bold mb-0">{{ $user->name }}</h5>
            <div class="text-muted small mt-1">{{ $user->email }}</div>

            <hr class="section-divider">

            <div class="d-flex flex-column gap-3 text-start">
                <div>
                    <div class="field-label mb-1">{{ __('profile.field_role') }}</div>
                    <div class="field-value">
                        <span class="badge bg-warning text-dark px-2 py-1">
                            <i class="bi bi-shield-lock me-1"></i>Administrator
                        </span>
                    </div>
                </div>
                <div>
                    <div class="field-label mb-1">{{ __('profile.field_joined') }}</div>
                    <div class="field-value">
                        <i class="bi bi-calendar3 me-1 text-muted"></i>
                        {{ $user->created_at->format('d M Y') }}
                    </div>
                </div>
                <div>
                    <div class="field-label mb-1">{{ __('profile.field_last_login') }}</div>
                    <div class="field-value text-muted small">
                        <i class="bi bi-clock me-1"></i>{{ now()->format('d M Y, H:i') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Right: Forms ─────────────────────────────────────────────────── --}}
    <div class="col-lg-8 d-flex flex-column gap-4">

        {{-- Update name / email --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-person-gear me-2 text-primary"></i>{{ __('profile.section_info') }}
                </h6>
            </div>
            <div class="card-body px-4 pb-4 pt-3">
                <form method="POST" action="{{ route('admin.profile.info') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">{{ __('profile.field_name') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-person text-muted"></i>
                                </span>
                                <input type="text" name="name"
                                       class="form-control border-start-0 @error('name') is-invalid @enderror"
                                       value="{{ old('name', $user->name) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">{{ __('profile.field_email') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-envelope text-muted"></i>
                                </span>
                                <input type="email" name="email"
                                       class="form-control border-start-0 @error('email') is-invalid @enderror"
                                       value="{{ old('email', $user->email) }}" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-lg me-1"></i>{{ __('profile.btn_save_info') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Change password --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 pb-0 px-4">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-lock me-2 text-warning"></i>{{ __('profile.section_password') }}
                </h6>
            </div>
            <div class="card-body px-4 pb-4 pt-3">
                <form method="POST" action="{{ route('admin.profile.password') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold small">{{ __('profile.field_current_password') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-lock text-muted"></i>
                                </span>
                                <input type="password" name="current_password"
                                       class="form-control border-start-0 @error('current_password') is-invalid @enderror"
                                       autocomplete="current-password">
                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">{{ __('profile.field_new_password') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-key text-muted"></i>
                                </span>
                                <input type="password" name="password"
                                       class="form-control border-start-0 @error('password') is-invalid @enderror"
                                       autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">{{ __('profile.field_confirm_password') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-key-fill text-muted"></i>
                                </span>
                                <input type="password" name="password_confirmation"
                                       class="form-control border-start-0"
                                       autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 d-flex align-items-center justify-content-between">
                        <span class="small text-muted">
                            <i class="bi bi-info-circle me-1"></i>{{ __('profile.password_hint') }}
                        </span>
                        <button type="submit" class="btn btn-warning px-4 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i>{{ __('profile.btn_save_password') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

@endsection
