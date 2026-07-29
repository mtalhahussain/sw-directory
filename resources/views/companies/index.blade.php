@extends('layouts.app')

@section('title', __('companies.page_title'))
@section('meta_description', __('companies.meta_desc'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
<style>
    .select2-container { width: 100% !important; }

    /* Typeahead suggestion dropdown */
    #search-suggestions {
        position: absolute;
        top: 100%;
        left: 0; right: 0;
        z-index: 1050;
        background: #fff;
        border: 1px solid #dee2e6;
        border-top: none;
        border-radius: 0 0 .5rem .5rem;
        box-shadow: 0 8px 24px rgba(0,0,0,.12);
        max-height: 360px;
        overflow-y: auto;
    }
    #search-suggestions .sug-item {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .6rem 1rem;
        cursor: pointer;
        border-bottom: 1px solid #f0f0f0;
        text-decoration: none;
        color: inherit;
    }
    #search-suggestions .sug-item:last-child { border-bottom: none; }
    #search-suggestions .sug-item:hover,
    #search-suggestions .sug-item.active { background: #f0f7ff; }
    #search-suggestions .sug-icon {
        width: 36px; height: 36px;
        border-radius: .4rem;
        background: rgba(0,91,154,.1);
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    #search-suggestions .sug-name { font-weight: 600; font-size: .9rem; }
    #search-suggestions .sug-meta { font-size: .78rem; color: #6c757d; }
</style>
@endpush

@section('content')
<div class="container">

    {{-- Hero / search --}}
    @if(!$isSearching)
    <div class="rounded-4 mb-0 position-relative overflow-hidden text-white text-center"
         style="background: linear-gradient(rgba(10,20,40,.6), rgba(10,20,40,.6)), var(--brand-dark); min-height:280px;">
        <div class="p-4 p-md-5">
            <h1 class="fw-bold mb-2" style="font-size:2.1rem;">{{ __('companies.homepage_title') }}</h1>
            <p class="text-white-50 mb-0">{{ __('companies.homepage_subtitle') }}</p>
        </div>
    </div>
    @else
    <div class="row justify-content-center mb-4">
        <div class="col-lg-8 text-center py-4">
            <img src="{{ asset('images/logo1.png') }}" alt="Logo" style="height:130px; width:auto;">
        </div>
    </div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ route('companies.index') }}"
          class="card shadow-sm mb-4 @if(!$isSearching) mx-auto position-relative mt-n5 @endif"
          style="@if(!$isSearching) max-width:900px; z-index:2; @endif">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-6 position-relative">
                    <label class="form-label small text-muted">{{ __('companies.search_label') }}</label>
                    <input type="text" name="q" id="searchInput" class="form-control" autocomplete="off"
                           placeholder="{{ __('companies.search_placeholder') }}" value="{{ request('q') }}">
                    <div id="search-suggestions" style="display:none;"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-muted">{{ __('companies.industry_label') }}</label>
                    <select name="industry" id="industrySelect" class="form-select">
                        <option value="">{{ __('companies.industry_all') }}</option>
                        @foreach($industries as $code => $desc)
                        <option value="{{ $code }}" @selected(request('industry') === $code)>{{ $desc }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>{{ __('companies.search_btn') }}
                    </button>
                </div>
            </div>
        </div>
    </form>

    @if(!$isSearching)
    <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 mb-2">
        <span class="small text-muted">{{ __('companies.example_label') }}</span>
        @foreach(['Målare', 'Elektriker', 'Restauranger', 'Bilverkstäder'] as $example)
        <a href="{{ route('companies.index', ['trade' => $example]) }}"
           class="badge rounded-pill text-decoration-none"
           style="background:rgba(0,91,154,.1);color:var(--brand-blue);">{{ $example }}</a>
        @endforeach
    </div>
    @if($companiesCount)
    <p class="text-center small text-muted mb-5">
        <i class="bi bi-check-circle-fill text-success me-1"></i>
        {{ __('companies.companies_in_database', ['count' => number_format($companiesCount, 0, ',', ' ')]) }}
    </p>
    @endif

    {{-- Populära sökningar --}}
    <h5 class="fw-semibold mb-3 text-center">{{ __('companies.popular_searches_title') }}</h5>
    <div class="row g-3 mb-5">
        @foreach($popularTrades as $trade)
        <div class="col-6 col-md-4 col-lg-2">
            <a href="{{ route('companies.index', ['trade' => $trade['keyword']]) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 py-3 text-center">
                    <i class="bi {{ $trade['icon'] }} text-primary fs-3 mb-2"></i>
                    <div class="small fw-semibold text-dark">{{ __('companies.' . $trade['lang_key']) }}</div>
                </div>
            </a>
        </div>
        @endforeach
    </div>

    {{-- Premium-företag just nu --}}
    @if($premiumSpotlight->isNotEmpty())
    <h5 class="fw-semibold mb-3">{{ __('companies.premium_spotlight_title') }}</h5>
    <div class="row g-3 mb-5">
        @foreach($premiumSpotlight as $spotlightCompany)
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <span class="badge badge-premium mb-2"><i class="bi bi-star-fill me-1"></i>{{ __('companies.badge_premium') }}</span>
                    <h6 class="fw-semibold">{{ $spotlightCompany->company_name }}</h6>
                    <div class="small text-muted mb-2">
                        {{ $spotlightCompany->industry_description }}
                        @if($spotlightCompany->city)<br><i class="bi bi-geo-alt me-1"></i>{{ $spotlightCompany->city }}@endif
                    </div>
                    <div class="d-flex gap-2">
                        @if($spotlightCompany->phone)
                        <a href="tel:{{ $spotlightCompany->phone }}" class="btn btn-sm btn-outline-primary flex-fill">
                            {{ __('companies.cta_call_short') }}
                        </a>
                        @endif
                        <a href="{{ route('companies.show', $spotlightCompany->slug) }}" class="btn btn-sm btn-primary flex-fill">
                            {{ __('companies.similar_view_profile') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Företag nära dig --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="fw-semibold mb-0">{{ __('companies.nearby_title') }} <span class="text-primary">{{ $nearbyCity }}</span></h5>
        <form method="GET" action="{{ route('companies.index') }}">
            <select name="nearby_city" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto;">
                @foreach(['Stockholm', 'Göteborg', 'Malmö', 'Uppsala', 'Örebro', 'Västerås'] as $cityOption)
                <option value="{{ $cityOption }}" @selected($nearbyCity === $cityOption)>{{ $cityOption }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="row g-3 mb-5">
        @foreach($nearbyCounts as $trade)
        <div class="col-6 col-md-4 col-lg-2">
            <a href="{{ route('companies.index', ['trade' => $trade['keyword'], 'city' => $nearbyCity]) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 text-center py-3">
                    <i class="bi {{ $trade['icon'] }} text-primary fs-4 mb-2"></i>
                    <div class="small fw-semibold text-dark">{{ __('companies.' . $trade['lang_key']) }}</div>
                    <div class="small text-muted">{{ $trade['count'] }} {{ __('companies.companies_suffix') }}</div>
                </div>
            </a>
        </div>
        @endforeach
    </div>
    @endif

    @if($isSearching)
    {{-- ── SEARCH RESULTS (tiered) ───────────────────────────────────── --}}

    @if($noExactMatchMessage)
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle me-2"></i>{{ $noExactMatchMessage }}
    </div>
    @endif

    @php $anyResults = false; @endphp

    @foreach($tiers as $tier)
        @continue($tier['companies']->isEmpty())
        @php $anyResults = true; @endphp

        <h5 class="fw-semibold mb-3">{{ $tier['title'] }}</h5>

        @if($tier['key'] === 'exact')
        <p class="text-muted small mb-3">
            {{ __('companies.showing_results', ['first' => $tier['companies']->firstItem(), 'last' => $tier['companies']->lastItem(), 'total' => number_format($tier['companies']->total(), 0, ',', ' ')]) }}
        </p>
        @endif

        <div class="row g-3 mb-5">
            @foreach($tier['companies'] as $company)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('companies.show', $company->slug) }}" class="text-decoration-none">
                    <div class="card h-100 shadow-sm border-0 @if($company->is_highlighted) border-start border-4 border-primary @endif">
                        <div class="card-body">
                            <div class="d-flex align-items-start gap-2">
                                @if($company->logo_path)
                                <img src="{{ asset('storage/' . $company->logo_path) }}"
                                     alt="{{ $company->company_name }}"
                                     class="rounded" style="width:48px;height:48px;object-fit:contain;">
                                @else
                                <div class="rounded bg-light d-flex align-items-center justify-content-center"
                                     style="width:48px;height:48px;flex-shrink:0;">
                                    <i class="bi bi-building text-muted fs-5"></i>
                                </div>
                                @endif
                                <div class="overflow-hidden">
                                    <h6 class="mb-0 text-dark fw-semibold text-truncate">{{ $company->company_name }}</h6>
                                    <small class="text-muted">{{ $company->organization_number }}</small>
                                    <div class="mt-1">
                                        @if($company->premium_badge)
                                        <span class="badge badge-premium me-1"><i class="bi bi-star-fill me-1"></i>{{ __('companies.badge_premium') }}</span>
                                        @endif
                                        @if($company->is_highlighted)
                                        <span class="badge badge-highlighted"><i class="bi bi-lightning me-1"></i>{{ __('companies.badge_highlighted') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="small text-muted">
                                @if($company->city)
                                <i class="bi bi-geo-alt me-1"></i>{{ $company->city }}@if($company->county), {{ $company->county }}@endif<br>
                                @elseif($company->registered_address)
                                <i class="bi bi-geo-alt me-1"></i>{{ $company->registered_address }}<br>
                                @endif
                                @if($company->industry_description)
                                <i class="bi bi-briefcase me-1"></i>{{ Str::limit($company->industry_description, 50) }}
                                @endif
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
    @endforeach

    @unless($anyResults)
    <div class="row g-3">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>{{ __('companies.no_results') }}
            </div>
        </div>
    </div>
    @endunless

    @if($exactTier && $exactTier['companies'] instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-4 d-flex justify-content-center">
        {{ $exactTier['companies']->links('pagination::bootstrap-5') }}
    </div>
    @endif

    @else
    {{-- ── LANDING CONTENT (no search active) ────────────────────────── --}}

    {{-- Browse by county --}}
    <h5 class="fw-semibold mb-3">{{ __('companies.browse_county') }}</h5>
    <div class="d-flex flex-wrap gap-2 mb-5">
        @foreach($counties->take(21) as $c)
        <a href="{{ route('companies.index', ['county' => $c]) }}"
           class="btn btn-sm btn-outline-secondary rounded-pill">
            <i class="bi bi-geo-alt me-1"></i>{{ $c }}
        </a>
        @endforeach
    </div>

    {{-- Popular industries --}}
    <h5 class="fw-semibold mb-3" id="industries">{{ __('companies.browse_industry') }}</h5>
    <div class="d-flex flex-wrap gap-2 mb-5">
        @foreach($industries->take(20) as $sni => $label)
        <a href="{{ route('companies.index', ['industry' => $sni]) }}"
           class="btn btn-sm rounded-pill"
           style="background:var(--brand-blue);color:#fff;border:none;">
            <i class="bi bi-briefcase me-1"></i>{{ $label }}
        </a>
        @endforeach
    </div>

    {{-- Bottom CTA banner --}}
    <div class="card border-0 shadow-sm mb-4" style="background:var(--brand-dark);">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3 text-white">
            <div>
                <div class="fw-bold fs-5">{{ __('companies.upsell_bottom_title') }}</div>
                <div class="text-white-50">{{ __('companies.upsell_bottom_desc') }}</div>
            </div>
            <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-lg fw-semibold text-nowrap"
               style="background:var(--brand-yellow);color:#1a1a1a;">
                {{ __('companies.upsell_read_more') }}
            </a>
        </div>
    </div>

    @endif

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $('#industrySelect').select2({
        theme: 'bootstrap-5',
        placeholder: "{{ __('companies.industry_all') }}",
        allowClear: true,
        width: '100%'
    });

    var suggestUrl = "{{ route('companies.suggest') }}";
    var foretag    = "{{ url('/foretag') }}";

(function () {
    var input  = document.getElementById('searchInput');
    var box    = document.getElementById('search-suggestions');
    var timer  = null;
    var active = -1;

    function suggest(q) {
        if (q.length < 2) { box.style.display = 'none'; return; }
        fetch(suggestUrl + '?q=' + encodeURIComponent(q))
            .then(function(r){ return r.json(); })
            .then(function(data) {
                if (!data.length) { box.style.display = 'none'; return; }
                active = -1;
                box.innerHTML = data.map(function(c) {
                    return '<a class="sug-item" href="' + foretag + '/' + c.slug + '">' +
                        '<div class="sug-icon"><i class="bi bi-building" style="color:var(--brand-blue)"></i></div>' +
                        '<div>' +
                            '<div class="sug-name">' + c.name + '</div>' +
                            '<div class="sug-meta">' + (c.city ? c.city + ' · ' : '') + c.org + '</div>' +
                        '</div>' +
                    '</a>';
                }).join('');
                box.style.display = 'block';
            });
    }

    input.addEventListener('input', function() {
        clearTimeout(timer);
        timer = setTimeout(function(){ suggest(input.value.trim()); }, 220);
    });

    // Keyboard navigation
    input.addEventListener('keydown', function(e) {
        var items = box.querySelectorAll('.sug-item');
        if (!items.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            active = Math.min(active + 1, items.length - 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            active = Math.max(active - 1, -1);
        } else if (e.key === 'Enter' && active >= 0) {
            e.preventDefault();
            window.location = items[active].href;
            return;
        } else if (e.key === 'Escape') {
            box.style.display = 'none'; active = -1; return;
        } else { return; }
        items.forEach(function(el, i){ el.classList.toggle('active', i === active); });
        if (active >= 0) items[active].scrollIntoView({ block: 'nearest' });
    });

    // Click suggestion = navigate directly (fill input too)
    box.addEventListener('mousedown', function(e) {
        var item = e.target.closest('.sug-item');
        if (item) { e.preventDefault(); window.location = item.href; }
    });

    // Hide on outside click
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !box.contains(e.target)) {
            box.style.display = 'none';
        }
    });

    // Re-show on focus if there's a value
    input.addEventListener('focus', function() {
        if (input.value.trim().length >= 2) suggest(input.value.trim());
    });
})();
</script>
@endpush
