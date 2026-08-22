<div class="card border-0 shadow-sm mb-4" id="reviews-card-{{ $company->id }}">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-star-half me-2 text-warning"></i>{{ __('companies.section_reviews') }}
        @if($company->is_premium && ($googleReviews['available'] ?? false) && $googleReviews['rating'] !== null)
        <span class="badge bg-warning text-dark ms-1">{{ $googleReviews['rating'] }} ({{ $googleReviews['total_ratings'] }})</span>
        @endif
    </div>
    <div class="card-body">
        @if($company->is_premium)
            @if($googleReviews['available'] ?? false)
                @if(($googleReviews['total_ratings'] ?? null) !== null)
                    <p class="small text-muted mb-3">{{ __('companies.reviews_based_on', ['count' => $googleReviews['total_ratings']]) }}</p>
                @endif

                @forelse($googleReviews['reviews'] as $review)
                    <div class="d-flex mb-3 pb-3 @if(!$loop->last) border-bottom @endif">
                        @if($review['photo'] ?? null)
                            <img src="{{ route('google.avatar', ['u' => $review['photo']]) }}" alt="{{ $review['author'] ?? '' }}"
                                 class="rounded-circle me-2 flex-shrink-0"
                                 style="width:40px;height:40px;object-fit:cover;"
                                 loading="lazy"
                                 onerror="this.onerror=null;this.outerHTML='<div class=\'rounded-circle bg-light d-flex align-items-center justify-content-center text-muted me-2 flex-shrink-0\' style=\'width:40px;height:40px;\'><i class=\'bi bi-person\'></i></div>';">
                        @else
                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-muted me-2 flex-shrink-0"
                                 style="width:40px;height:40px;">
                                <i class="bi bi-person"></i>
                            </div>
                        @endif
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $review['author'] ?? '' }}</strong>
                                @php $stars = max(0, min(5, (int) ($review['rating'] ?? 0))); @endphp
                                <span class="text-warning">{{ str_repeat('★', $stars) }}{{ str_repeat('☆', 5 - $stars) }}</span>
                            </div>
                            <p class="mb-1 small text-muted">{{ $review['text'] ?? '' }}</p>
                            <p class="mb-0 small text-muted"><em>{{ $review['relative_time'] ?? '' }}</em></p>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">{{ __('companies.reviews_none_yet') }}</p>
                @endforelse

                @if($googleReviews['map_url'])
                    <hr>
                    <a href="{{ $googleReviews['map_url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-google me-1"></i>{{ __('companies.reviews_view_on_google', ['count' => $googleReviews['total_ratings']]) }}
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
