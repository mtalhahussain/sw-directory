<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-star-half me-2 text-warning"></i>{{ __('companies.section_reviews') }}
        @if($company->is_premium && ($googleReviews['available'] ?? false) && $googleReviews['rating'] !== null)
        <span class="badge bg-warning text-dark ms-1">{{ $googleReviews['rating'] }} ({{ $googleReviews['total_ratings'] }})</span>
        @endif
    </div>
    <div class="card-body">
        @if($company->is_premium)
            @if($googleReviews['available'] ?? false)
                @forelse($googleReviews['reviews'] as $review)
                <div class="mb-3 pb-3 @if(!$loop->last) border-bottom @endif">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $review['author'] }}</strong>
                        @php $stars = max(0, min(5, (int) ($review['rating'] ?? 0))); @endphp
                        <span class="text-warning">{{ str_repeat('★', $stars) }}{{ str_repeat('☆', 5 - $stars) }}</span>
                    </div>
                    <p class="mb-1 small text-muted">{{ $review['text'] }}</p>
                    <p class="mb-0 small text-muted"><em>{{ $review['relative_time'] }}</em></p>
                </div>
                @empty
                <p class="text-muted small mb-0">{{ __('companies.reviews_none_yet') }}</p>
                @endforelse

                @if($googleReviews['map_url'])
                <hr>
                <a href="{{ $googleReviews['map_url'] }}" target="_blank" rel="noopener" class="small">
                    {{ __('companies.reviews_view_on_google') }} <i class="bi bi-box-arrow-up-right"></i>
                </a>
                @endif
            @else
                <p class="text-muted small mb-0">{{ __('companies.reviews_unavailable') }}</p>
            @endif
        @else
            <div class="position-relative ratio ratio-16x9 mb-2 rounded overflow-hidden">
                <div class="w-100 h-100" aria-hidden="true"
                     style="background: linear-gradient(135deg, #fff3cd, #ffe08a 45%, #fff3cd); filter: blur(6px); pointer-events: none;"></div>
                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center bg-dark bg-opacity-50 text-white p-3">
                    <i class="bi bi-lock-fill fs-3 mb-2"></i>
                    <p class="small mb-2">{{ __('companies.reviews_upsell_desc') }}</p>
                    <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-sm btn-warning fw-semibold">
                        {{ __('companies.reviews_upsell_cta') }}
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>
