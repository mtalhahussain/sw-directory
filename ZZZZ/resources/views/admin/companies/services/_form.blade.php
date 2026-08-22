<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-tools me-2 text-primary"></i>{{ __('admin.section_services') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label small fw-medium">{{ __('admin.service_title') }} <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $service->title ?? '') }}" maxlength="255" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">{{ __('admin.service_icon') }}</label>
                @include('admin.partials._icon-picker', [
                    'name' => 'icon',
                    'value' => old('icon', $service->icon ?? ''),
                    'placeholder' => 'bi-tools',
                ])
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">{{ __('admin.service_description') }}</label>
                <textarea name="description" rows="3" class="form-control" maxlength="1000">{{ old('description', $service->description ?? '') }}</textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">{{ __('admin.service_sort_order') }}</label>
                <input type="number" name="sort_order" class="form-control" min="0" max="9999"
                       value="{{ old('sort_order', $service->sort_order ?? 0) }}">
            </div>
        </div>
    </div>
</div>
