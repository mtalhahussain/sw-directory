@if($company->full_address)
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-map me-2 text-primary"></i>Hitta hit
    </div>
    <div class="card-body">
        @if(config('services.google_maps.embed_key'))
        <div class="ratio ratio-16x9 mb-2">
            <iframe src="https://www.google.com/maps/embed/v1/place?key={{ config('services.google_maps.embed_key') }}&q={{ urlencode($company->full_address) }}"
                    style="border:0;" allowfullscreen loading="lazy"></iframe>
        </div>
        @endif
        <p class="small text-muted mb-1">{{ $company->full_address }}</p>
        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($company->full_address) }}"
           target="_blank" rel="noopener" class="small">
            Visa större karta <i class="bi bi-box-arrow-up-right"></i>
        </a>
    </div>
</div>
@endif
