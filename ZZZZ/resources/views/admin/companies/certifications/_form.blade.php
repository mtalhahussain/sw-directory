<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-patch-check me-2 text-primary"></i>{{ __('admin.section_certifications') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label small fw-medium">{{ __('admin.cert_title') }} <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $certification->title ?? '') }}" maxlength="255" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">{{ __('admin.cert_icon') }}</label>
                @include('admin.partials._icon-picker', [
                    'name' => 'icon',
                    'value' => old('icon', $certification->icon ?? ''),
                    'placeholder' => 'bi-patch-check-fill',
                ])
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">{{ __('admin.cert_sort_order') }}</label>
                <input type="number" name="sort_order" class="form-control" min="0" max="9999"
                       value="{{ old('sort_order', $certification->sort_order ?? 0) }}">
            </div>
        </div>
    </div>
</div>
