@if($company->full_address)
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-map me-2 text-primary"></i>{{ __('companies.section_map') }}
    </div>
    <div class="card-body">
        @if($company->is_premium)
            @if(config('services.google_maps.embed_key'))
            <div class="ratio ratio-16x9 mb-2">
                <iframe src="https://www.google.com/maps/embed/v1/place?key={{ config('services.google_maps.embed_key') }}&q={{ urlencode($company->full_address) }}"
                        style="border:0;" allowfullscreen loading="lazy"></iframe>
            </div>
            @endif
            <p class="small text-muted mb-1">{{ $company->full_address }}</p>
            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($company->full_address) }}"
               target="_blank" rel="noopener" class="small">
                {{ __('companies.view_larger_map') }} <i class="bi bi-box-arrow-up-right"></i>
            </a>
        @else
            <div class="position-relative ratio ratio-16x9 mb-2 rounded overflow-hidden">
                <div class="w-100 h-100" aria-hidden="true"
                     style="background: linear-gradient(135deg, #c8e6c9, #90caf9 45%, #c8e6c9); filter: blur(6px); pointer-events: none;"></div>
                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center bg-dark bg-opacity-50 text-white p-3">
                    <i class="bi bi-lock-fill fs-3 mb-2"></i>
                    <p class="small mb-2">{{ __('companies.map_upsell_desc') }}</p>
                    <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-sm btn-warning fw-semibold">
                        {{ __('companies.map_upsell_cta') }}
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>
@endif
