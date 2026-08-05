@extends('layouts.admin')

@section('title', __('admin.settings_title'))

@section('content')
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-image me-2 text-primary"></i>{{ __('admin.settings_hero_image') }}
    </div>
    <div class="card-body">
        <p class="text-muted small">{{ __('admin.settings_hero_image_hint') }}</p>

        @if($heroImagePath)
        <div class="mb-3">
            <div class="small fw-medium mb-2">{{ __('admin.settings_hero_current') }}</div>
            <img src="{{ asset('storage/' . $heroImagePath) }}" alt=""
                 class="rounded border" style="max-width:100%; max-height:220px; object-fit:cover;">
        </div>
        @else
        <div class="alert alert-light border small mb-3">
            <i class="bi bi-info-circle me-1"></i>{{ __('admin.settings_hero_none') }}
        </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <input type="file" name="hero_image" class="form-control @error('hero_image') is-invalid @enderror" accept="image/*">
                @error('hero_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>{{ __('admin.settings_save_btn') }}
                </button>
                @if($heroImagePath)
                <form method="POST" action="{{ route('admin.settings.hero-image.destroy') }}"
                      data-confirm="{{ __('admin.settings_hero_confirm_remove') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-trash me-1"></i>{{ __('admin.settings_hero_remove') }}
                    </button>
                </form>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
