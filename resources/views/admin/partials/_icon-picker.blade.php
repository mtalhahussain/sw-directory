@php
    $iconPickerId = 'icon-picker-' . uniqid();
    $iconValue = $value ?? '';
@endphp
<div data-icon-picker="{{ $iconPickerId }}">
    <div class="input-group">
        <span class="input-group-text bg-white" id="{{ $iconPickerId }}-preview">
            <i class="bi {{ $iconValue ?: 'bi-question-circle' }} fs-5"></i>
        </span>
        <input type="text" name="{{ $name }}" id="{{ $iconPickerId }}-input" class="form-control"
               placeholder="{{ $placeholder ?? 'bi-tools' }}" maxlength="100"
               value="{{ $iconValue }}" autocomplete="off">
        <button class="btn btn-outline-secondary" type="button"
                data-bs-toggle="modal" data-bs-target="#{{ $iconPickerId }}-modal">
            <i class="bi bi-grid-3x3-gap me-1"></i>{{ __('admin.icon_picker_choose') }}
        </button>
    </div>

    <div class="modal fade" id="{{ $iconPickerId }}-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title mb-0">{{ __('admin.icon_picker_title') }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body d-flex flex-column p-0">
                    <div class="p-3 pb-0 bg-white position-sticky top-0" style="z-index: 1;">
                        <input type="search" class="form-control mb-3" id="{{ $iconPickerId }}-search"
                               placeholder="{{ __('admin.icon_picker_search') }}">
                    </div>
                    <div class="px-3 pb-3 overflow-auto" style="max-height: 60vh;">
                        <div class="row g-2" id="{{ $iconPickerId }}-grid"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    @once
        <script src="/assets/admin-js/bootstrap-icons-data.js"></script>
        <script src="/assets/admin-js/icon-picker.js"></script>
    @endonce
@endpush
