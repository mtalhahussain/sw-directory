@if($company->images->where('type', 'gallery')->count())
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-images me-2 text-primary"></i>{{ __('companies.section_gallery') }}
    </div>
    <div class="card-body">
        <div class="row g-2">
            @foreach($company->images->where('type', 'gallery') as $img)
            <div class="col-6 col-md-4">
                <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? $img->caption }}"
                     class="rounded w-100" style="height:140px; object-fit:cover;" loading="lazy">
                @if($img->caption)
                <p class="small text-muted mt-1 mb-0">{{ $img->caption }}</p>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif
