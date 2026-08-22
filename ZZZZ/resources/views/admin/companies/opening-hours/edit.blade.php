@extends('layouts.admin')

@section('title', __('admin.hours_edit_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.hours_edit_heading') }}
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

<form method="POST" action="{{ route('admin.companies.opening-hours.update', $company) }}">
    @csrf
    @method('PUT')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-clock me-2 text-primary"></i>{{ __('admin.section_hours') }}
        </div>
        <div class="card-body">
            @foreach($openingHours as $day => $hour)
            <div class="row g-3 align-items-center @if(!$loop->last) border-bottom pb-3 mb-3 @endif">
                <div class="col-md-3 fw-medium">{{ __('admin.hours_day_' . $day) }}</div>
                <div class="col-md-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input day-closed-toggle" type="checkbox"
                               id="closed-{{ $day }}"
                               name="days[{{ $day }}][is_closed]" value="1"
                               data-day="{{ $day }}"
                               @checked(old("days.$day.is_closed", $hour->is_closed))>
                        <label class="form-check-label small" for="closed-{{ $day }}">{{ __('admin.hours_closed') }}</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">{{ __('admin.hours_open_time') }}</label>
                    <input type="time" name="days[{{ $day }}][open_time]" id="open-{{ $day }}"
                           class="form-control form-control-sm"
                           value="{{ old("days.$day.open_time", $hour->open_time ? substr($hour->open_time, 0, 5) : '') }}"
                           @disabled(old("days.$day.is_closed", $hour->is_closed))>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">{{ __('admin.hours_close_time') }}</label>
                    <input type="time" name="days[{{ $day }}][close_time]" id="close-{{ $day }}"
                           class="form-control form-control-sm"
                           value="{{ old("days.$day.close_time", $hour->close_time ? substr($hour->close_time, 0, 5) : '') }}"
                           @disabled(old("days.$day.is_closed", $hour->is_closed))>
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

@push('scripts')
<script>
document.querySelectorAll('.day-closed-toggle').forEach(function (toggle) {
    toggle.addEventListener('change', function () {
        var day = this.dataset.day;
        var disabled = this.checked;
        document.getElementById('open-' + day).disabled = disabled;
        document.getElementById('close-' + day).disabled = disabled;
    });
});
</script>
@endpush
