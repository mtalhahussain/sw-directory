@extends('layouts.app')

@section('title', __('companies.page_title'))
@section('meta_description', __('companies.meta_desc'))
@section('main_class', $isSearching ? 'pt-4 pb-5' : 'py-0')

@push('styles')
@if($isSearching)
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
<style>.select2-container { width: 100% !important; }</style>
@endif
<style>
    /* Typeahead suggestion dropdown */
    #search-suggestions {
        position: absolute;
        top: 100%;
        left: 0; right: 0;
        z-index: 9999;
        background: #fff;
        border: 1px solid #dee2e6;
        border-top: none;
        border-radius: 0 0 .75rem .75rem;
        box-shadow: 0 8px 24px rgba(0,0,0,.12);
        max-height: 360px;
        overflow-y: auto;
        text-align: left;
    }
    #search-suggestions .sug-item {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .6rem 1rem;
        cursor: pointer;
        border-bottom: 1px solid #f0f0f0;
        text-decoration: none;
        color: #212529 !important;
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
        overflow: hidden;
    }
    #search-suggestions .sug-icon img { width: 100%; height: 100%; object-fit: contain; }
    #search-suggestions .sug-name { font-weight: 600; font-size: .9rem; color: #212529 !important; }
    #search-suggestions .sug-meta { font-size: .78rem; color: #6c757d !important; }

    /* ── Hero ─────────────────────────────────────────────────────── */
    .hero-banner {
        position: relative;
        min-height: 500px;
        display: flex;
        align-items: center;
    }
    .hero-banner svg.hero-skyline {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
    }
    .hero-banner .hero-uploaded-image {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .hero-banner .hero-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(8,14,28,.62) 0%, rgba(8,14,28,.28) 45%, rgba(8,14,28,.6) 100%);
    }
    .hero-content { position: relative; z-index: 2; width: 100%; }
    .hero-search-bar {
        background: #fff;
        border-radius: 50rem;
        padding: .4rem .4rem .4rem 1.5rem;
        box-shadow: 0 12px 30px rgba(0,0,0,.25);
        max-width: 720px;
    }
    .hero-search-bar input {
        border: none;
        outline: none;
        font-size: 1rem;
        flex: 1;
    }
    .hero-search-bar input:focus { box-shadow: none; }
    .hero-search-bar button {
        border-radius: 50rem;
        background: var(--brand-dark);
        border: none;
        color: #fff;
        font-weight: 600;
        padding: .6rem 1.75rem;
    }
    .hero-search-bar button:hover { background: #10101c; }
    .hero-pill {
        background: rgba(10,18,36,.55);
        border: 1px solid rgba(255,255,255,.25);
        color: #fff;
        backdrop-filter: blur(2px);
        font-size: .82rem;
    }
    .hero-pill:hover { background: rgba(10,18,36,.75); color: #fff; }

    /* ── Popular searches ─────────────────────────────────────────── */
    .trade-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: .75rem;
    }
    @media (min-width: 576px) { .trade-grid { grid-template-columns: repeat(5, 1fr); } }
    @media (min-width: 1200px) { .trade-grid { grid-template-columns: repeat(10, 1fr); } }
    .trade-tile {
        border: 1px solid #eef0f3;
        border-radius: .75rem;
        text-align: center;
        padding: 1.1rem .5rem;
        background: #fff;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }
    .trade-tile:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(0,91,154,.12);
        border-color: rgba(0,91,154,.25);
    }

    /* ── Premium spotlight ────────────────────────────────────────── */
    .spotlight-card { border: 1px solid #eef0f3; border-radius: .9rem; overflow: hidden; background: #fff; }
    .spotlight-cover {
        height: 130px;
        position: relative;
        background: linear-gradient(135deg, var(--brand-blue), var(--brand-dark));
    }
    .spotlight-cover img { width: 100%; height: 100%; object-fit: cover; }
    .spotlight-cover .spotlight-icon {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,.35);
        font-size: 2.75rem;
    }
    .spotlight-ribbon {
        position: absolute; top: .6rem; left: .6rem;
        background: linear-gradient(135deg, #FFD700, #FFA500);
        color: #1a1a1a; font-weight: 700; font-size: .72rem;
        padding: .25rem .6rem; border-radius: .35rem;
    }
    .spotlight-logo {
        width: 56px; height: 56px;
        border-radius: 50%;
        background: #fff;
        border: 3px solid #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,.15);
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; color: var(--brand-blue);
        overflow: hidden;
        margin-top: -32px;
        margin-left: 1rem;
        position: relative;
        z-index: 2;
    }
    .spotlight-logo img { width: 100%; height: 100%; object-fit: contain; }

    /* ── Category grid ────────────────────────────────────────────── */
    .category-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: .9rem; }
    @media (min-width: 768px) { .category-grid { grid-template-columns: repeat(5, 1fr); } }
    .category-tile {
        border: 1px solid #eef0f3;
        border-radius: .75rem;
        background: #fff;
        padding: 1.1rem;
        display: flex; align-items: center; gap: .85rem;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .category-tile:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(0,91,154,.12); }
    .category-tile i { font-size: 1.4rem; color: var(--brand-blue); }
    .category-tile .fw-semibold { font-size: .92rem; line-height: 1.2; }

    /* ── CTA banner ───────────────────────────────────────────────── */
    .upsell-banner {
        background: linear-gradient(120deg, var(--brand-dark) 0%, #16213e 100%);
        border-radius: 1rem;
        overflow: hidden;
    }
    .upsell-preview-card {
        background: #fff;
        border-radius: .6rem;
        padding: .85rem 1rem;
        box-shadow: 0 16px 40px rgba(0,0,0,.35);
        max-width: 260px;
        transform: rotate(-2deg);
    }
    .upsell-preview-card small { color: #6c757d; }

    /* ── Trust strip ──────────────────────────────────────────────── */
    .trust-strip { display: flex; flex-wrap: wrap; justify-content: center; gap: 2.5rem; }
    .trust-strip .trust-item { display: flex; align-items: center; gap: .5rem; color: #495057; font-weight: 500; font-size: .92rem; }
    .trust-strip .trust-item i { color: var(--brand-blue); font-size: 1.1rem; }

    /* ── Search results (tiered listing) ─────────────────────────── */
    .results-search-bar {
        background: #fff;
        border: 1px solid #eef0f3;
        border-radius: 50rem;
        padding: .4rem .4rem .4rem 1.5rem;
        box-shadow: 0 10px 28px rgba(0,0,0,.07);
        width: 100%;
    }
    .results-search-bar input[type="text"] {
        border: none;
        outline: none;
        background: transparent;
        font-size: 1rem;
        flex: 1;
        min-width: 120px;
    }
    .results-search-bar input:focus { box-shadow: none; }
    .results-search-bar .bar-divider { width: 1px; height: 24px; background: #e3e6eb; }
    .results-search-bar .select2-container { max-width: 340px; flex: 0 1 340px; }
    .results-search-bar .select2-selection,
    .results-search-bar .form-select {
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        font-size: .88rem;
        color: #495057;
    }
    .results-search-bar button[type="submit"] {
        border-radius: 50rem;
        background: var(--brand-dark);
        border: none;
        color: #fff;
        font-weight: 600;
        padding: .6rem 1.75rem;
        white-space: nowrap;
    }
    .results-search-bar button[type="submit"]:hover { background: #10101c; }
    @media (max-width: 767.98px) {
        .results-search-bar { border-radius: 1.25rem; padding: .75rem; flex-wrap: wrap; }
        .results-search-bar .bar-divider { display: none; }
        .results-search-bar .select2-container { flex: 1 1 100%; max-width: 100%; order: 3; }
        .results-search-bar button[type="submit"] { flex: 1 1 100%; order: 4; }
    }

    .search-alert {
        border: none;
        border-radius: 1rem;
        background: rgba(0,91,154,.07);
        color: #0a3d62;
    }

    .result-spotlight-card {
        border: 1px solid #eef0f3;
        border-radius: .9rem;
        overflow: hidden;
        background: #fff;
        display: flex;
        flex-direction: column;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }
    .result-spotlight-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(0,91,154,.12);
        border-color: rgba(0,91,154,.25);
    }
    .result-spotlight-cover {
        height: 100px;
        position: relative;
        background: linear-gradient(135deg, var(--brand-blue), var(--brand-dark));
    }
    .result-spotlight-cover .spotlight-icon {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,.35);
        font-size: 2.1rem;
    }
    .result-spotlight-logo {
        width: 52px; height: 52px;
        border-radius: 50%;
        background: #fff;
        border: 3px solid #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,.15);
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; color: var(--brand-blue);
        overflow: hidden;
        margin-top: -26px;
        margin-left: 1rem;
        position: relative;
        z-index: 2;
    }
    .result-spotlight-logo img { width: 100%; height: 100%; object-fit: contain; }
    .result-meta i { color: var(--brand-blue); }

    .empty-state {
        border: 1px dashed #dde2ea;
        border-radius: 1rem;
        text-align: center;
        padding: 3rem 1.5rem;
        color: #6c757d;
        background: #fff;
    }
    .empty-state i { font-size: 2rem; color: var(--brand-blue); display: block; margin-bottom: .75rem; }

    .pagination .page-link { border-radius: .5rem; margin: 0 .15rem; border-color: #eef0f3; color: #33415c; }
    .pagination .page-item.active .page-link { background: var(--brand-blue); border-color: var(--brand-blue); color: #fff; font-weight: 600; }
    .pagination .page-item.active .page-link:hover { color: #fff; background: var(--brand-blue); }
    .pagination .page-link:hover { color: var(--brand-dark); background: #f4f6f9; }
    .pagination .page-item.disabled .page-link { color: #9aa3b2; }
</style>
@endpush

@section('content')

@if(!$isSearching)
{{-- ══════════════════════════ HERO ══════════════════════════════ --}}
<div class="hero-banner mb-5">
    @if($heroImagePath)
    <img class="hero-uploaded-image" src="{{ asset('storage/' . $heroImagePath) }}" alt="">
    @else
    <svg class="hero-skyline" viewBox="0 0 1440 480" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
        <defs>
            <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%"  stop-color="#16213e"/>
                <stop offset="45%" stop-color="#3d3a5c"/>
                <stop offset="78%" stop-color="#a86b4c"/>
                <stop offset="100%" stop-color="#e8a662"/>
            </linearGradient>
            <linearGradient id="water" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%"  stop-color="#e8a662" stop-opacity=".55"/>
                <stop offset="100%" stop-color="#16213e" stop-opacity=".9"/>
            </linearGradient>
            <radialGradient id="glow" cx="50%" cy="100%" r="70%">
                <stop offset="0%" stop-color="#ffd9a0" stop-opacity=".55"/>
                <stop offset="100%" stop-color="#ffd9a0" stop-opacity="0"/>
            </radialGradient>
        </defs>

        <rect x="0" y="0" width="1440" height="480" fill="url(#sky)"/>
        <ellipse cx="720" cy="360" rx="500" ry="160" fill="url(#glow)"/>

        {{-- water --}}
        <rect x="0" y="360" width="1440" height="120" fill="url(#water)"/>
        <g stroke="#ffd9a0" stroke-opacity=".2">
            <line x1="0" y1="385" x2="1440" y2="385"/>
            <line x1="0" y1="405" x2="1440" y2="405"/>
            <line x1="0" y1="425" x2="1440" y2="425"/>
        </g>

        {{-- left building cluster --}}
        <g fill="#0e1626">
            <rect x="0"   y="260" width="70"  height="140"/>
            <rect x="60"  y="220" width="60"  height="180"/>
            <rect x="110" y="160" width="26"  height="240"/>
            <rect x="115" y="90"  width="16"  height="80"/>
            <polygon points="115,90 123,55 131,90"/>
            <rect x="150" y="240" width="90"  height="160"/>
            <rect x="245" y="270" width="70"  height="130"/>
        </g>
        {{-- left windows --}}
        <g fill="#ffd76b" fill-opacity=".55">
            <rect x="12" y="280" width="8" height="10"/><rect x="30" y="280" width="8" height="10"/>
            <rect x="12" y="310" width="8" height="10"/><rect x="48" y="310" width="8" height="10"/>
            <rect x="75" y="245" width="8" height="10"/><rect x="95" y="245" width="8" height="10"/>
            <rect x="75" y="275" width="8" height="10"/><rect x="95" y="305" width="8" height="10"/>
            <rect x="165" y="265" width="9" height="12"/><rect x="190" y="265" width="9" height="12"/>
            <rect x="215" y="295" width="9" height="12"/><rect x="165" y="325" width="9" height="12"/>
        </g>

        {{-- right building cluster --}}
        <g fill="#101a33">
            <rect x="1120" y="280" width="80"  height="120"/>
            <rect x="1195" y="230" width="55"  height="170"/>
            <rect x="1245" y="170" width="24"  height="230"/>
            <circle cx="1257" cy="150" r="12"/>
            <rect x="1280" y="250" width="95"  height="150"/>
            <rect x="1370" y="290" width="70"  height="110"/>
        </g>
        <g fill="#ffd76b" fill-opacity=".5">
            <rect x="1135" y="300" width="9" height="11"/><rect x="1160" y="300" width="9" height="11"/>
            <rect x="1135" y="330" width="9" height="11"/><rect x="1175" y="330" width="9" height="11"/>
            <rect x="1210" y="255" width="8" height="11"/><rect x="1210" y="285" width="8" height="11"/>
            <rect x="1300" y="270" width="9" height="12"/><rect x="1330" y="270" width="9" height="12"/>
            <rect x="1300" y="310" width="9" height="12"/><rect x="1350" y="310" width="9" height="12"/>
        </g>
    </svg>
    @endif
    <div class="hero-scrim"></div>

    <div class="hero-content container text-white text-center py-5">
        <h1 class="fw-bold mb-2" style="font-size:2.4rem;">{{ __('companies.homepage_title') }}</h1>
        <p class="text-white-50 mb-4">{{ __('companies.homepage_subtitle') }}</p>

        <form method="GET" action="{{ route('companies.index') }}" class="mx-auto mb-3">
            <div class="hero-search-bar d-flex align-items-center mx-auto position-relative">
                <i class="bi bi-search text-muted me-2"></i>
                <input type="text" name="q" id="searchInput" autocomplete="off"
                       placeholder="{{ __('companies.search_placeholder') }}" value="{{ request('q') }}">
                <button type="submit">{{ __('companies.search_btn') }}</button>
                <div id="search-suggestions" style="display:none;"></div>
            </div>
        </form>

        <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 mb-3">
            <span class="small text-white-50">{{ __('companies.example_label') }}</span>
            @foreach([
                ['label' => 'Målare', 'trade' => 'Målare'],
                ['label' => 'Målare Stockholm', 'trade' => 'Målare', 'city' => 'Stockholm'],
                ['label' => 'Elektriker Västerås', 'trade' => 'Elektriker', 'city' => 'Västerås'],
                ['label' => 'Restauranger Malmö', 'trade' => 'Restaurang', 'city' => 'Malmö'],
            ] as $example)
            <a href="{{ route('companies.index', array_filter(['trade' => $example['trade'], 'city' => $example['city'] ?? null])) }}"
               class="badge rounded-pill text-decoration-none hero-pill py-2 px-3">{{ $example['label'] }}</a>
            @endforeach
        </div>

        @if($companiesCount)
        <p class="small text-white-50 mb-0">
            <i class="bi bi-check-circle-fill text-success me-1"></i>
            {{ __('companies.companies_in_database', ['count' => number_format($companiesCount, 0, ',', ' ')]) }}
        </p>
        @endif
    </div>
</div>
@else
<div class="container pt-4">
    {{-- Filters --}}
    <form method="GET" action="{{ route('companies.index') }}" class="mb-4">
        <div class="results-search-bar d-flex align-items-center gap-2 position-relative">
            <i class="bi bi-search text-muted me-1"></i>
            <input type="text" name="q" id="searchInput" autocomplete="off"
                   placeholder="{{ __('companies.search_placeholder') }}" value="{{ request('q') }}">
            <div class="bar-divider"></div>
            <select name="industry" id="industrySelect" class="form-select">
                <option value="">{{ __('companies.industry_all') }}</option>
                @foreach($industries as $code => $desc)
                <option value="{{ $code }}" @selected(request('industry') === $code)>{{ $desc }}</option>
                @endforeach
            </select>
            <button type="submit">{{ __('companies.search_btn') }}</button>
            <div id="search-suggestions" style="display:none;"></div>
        </div>
    </form>
</div>
@endif

<div class="container">

    @if(!$isSearching)

    {{-- Populära sökningar --}}
    <h5 class="fw-semibold mb-3 text-center">{{ __('companies.popular_searches_title') }}</h5>
    <div class="trade-grid mb-5">
        @foreach($popularTrades as $trade)
        <a href="{{ route('companies.index', ['trade' => $trade['keyword']]) }}" class="text-decoration-none">
            <div class="trade-tile">
                <i class="bi {{ $trade['icon'] }} text-primary fs-3 mb-2 d-block"></i>
                <div class="small fw-semibold text-dark">{{ __('companies.' . $trade['lang_key']) }}</div>
            </div>
        </a>
        @endforeach
    </div>

    {{-- Premium-företag just nu --}}
    @if($premiumSpotlight->isNotEmpty())
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="fw-semibold mb-0">{{ __('companies.premium_spotlight_title') }}</h5>
        <a href="{{ route('companies.index', ['premium' => 1]) }}" class="small fw-semibold text-decoration-none">
            {{ __('companies.view_all_premium') }} <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="row g-3 mb-5">
        @foreach($premiumSpotlight as $spotlightCompany)
        @php
            $cover = $spotlightCompany->images->firstWhere('type', 'hero')
                  ?? $spotlightCompany->images->firstWhere('type', 'cover')
                  ?? $spotlightCompany->images->firstWhere('type', 'gallery');
            $words = preg_split('/\s+/', trim($spotlightCompany->company_name));
            $initials = strtoupper(mb_substr($words[0] ?? '', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
        @endphp
        <div class="col-md-6 col-lg-3">
            <div class="spotlight-card h-100">
                <div class="spotlight-cover">
                    @if($cover)
                    <img src="{{ asset('storage/' . $cover->image_path) }}" alt="{{ $spotlightCompany->company_name }}">
                    @else
                    <div class="spotlight-icon"><i class="bi bi-building"></i></div>
                    @endif
                    <span class="spotlight-ribbon"><i class="bi bi-star-fill me-1"></i>{{ __('companies.badge_premium') }}</span>
                </div>
                <div class="spotlight-logo">
                    @if($spotlightCompany->logo_path)
                    <img src="{{ asset('storage/' . $spotlightCompany->logo_path) }}" alt="{{ $spotlightCompany->company_name }}">
                    @else
                    {{ $initials }}
                    @endif
                </div>
                <div class="p-3 pt-2">
                    <h6 class="fw-semibold mb-1">{{ $spotlightCompany->company_name }}</h6>
                    <div class="small text-muted mb-2">
                        {{ Str::limit($spotlightCompany->sni_description ?: $spotlightCompany->industry_description, 40) }}
                        @if($spotlightCompany->city)<br><i class="bi bi-geo-alt me-1"></i>{{ $spotlightCompany->city }}@endif
                    </div>
                    <div class="mt-2">
                        <a href="{{ route('companies.show', $spotlightCompany) }}" class="btn btn-sm btn-primary w-100">
                            {{ __('companies.cta_view_profile') }}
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
            <select name="nearby_city" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 300px;height: 42px;border-radius: 10px;">
                @foreach($nearbyCities as $cityOption)
                <option value="{{ $cityOption }}" @selected($nearbyCity === $cityOption)>{{ $cityOption }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="row g-3 mb-5">
        @foreach($nearbyCounts as $trade)
        <div class="col-6 col-md-4 col-lg-2">
            <a href="{{ route('companies.index', ['trade' => $trade['keyword'], 'city' => $nearbyCity]) }}" class="text-decoration-none">
                <div class="trade-tile h-100">
                    <i class="bi {{ $trade['icon'] }} text-primary fs-4 mb-2 d-block"></i>
                    <div class="small fw-semibold text-dark">{{ __('companies.' . $trade['lang_key']) }}</div>
                    <div class="small text-muted">{{ $trade['count'] }} {{ __('companies.companies_suffix') }}</div>
                </div>
            </a>
        </div>
        @endforeach
    </div>

    {{-- Hitta företag efter bransch --}}
    <h5 class="fw-semibold mb-3">{{ __('companies.browse_by_category_title') }}</h5>
    <div class="category-grid mb-5">
        @foreach($broadCategories as $cat)
        <a href="{{ route('companies.index', ['category' => $cat['key']]) }}" class="text-decoration-none">
            <div class="category-tile h-100">
                <i class="bi {{ $cat['icon'] }}"></i>
                <span class="fw-semibold text-dark">{{ __('companies.' . $cat['lang_key']) }}</span>
            </div>
        </a>
        @endforeach
    </div>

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

    {{-- Bottom CTA banner --}}
    <div class="upsell-banner mb-4">
        <div class="row g-0 align-items-center">
            <div class="col-lg-7 p-4 p-lg-5 text-white">
                <div class="fw-bold fs-3 mb-2">{{ __('companies.upsell_bottom_title') }}</div>
                <p class="text-white-50 mb-3">{{ __('companies.upsell_bottom_desc') }}</p>
                <ul class="list-unstyled mb-4">
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>{{ __('companies.upsell_bottom_point_1') }}</li>
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>{{ __('companies.upsell_bottom_point_2') }}</li>
                    <li class="mb-0"><i class="bi bi-check-circle-fill text-success me-2"></i>{{ __('companies.upsell_bottom_point_3') }}</li>
                </ul>
                <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-lg fw-semibold text-nowrap"
                   style="background:var(--brand-yellow);color:#1a1a1a;">
                    {{ __('companies.upsell_bottom_cta') }} <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="col-lg-5 d-none d-lg-flex justify-content-center p-4">
                <div class="upsell-preview-card">
                    <span class="badge badge-premium mb-2"><i class="bi bi-star-fill me-1"></i>{{ __('companies.badge_premium') }}</span>
                    <h6 class="fw-semibold mb-1">{{ __('companies.upsell_bottom_title') }}</h6>
                    <small class="d-block mb-2">
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                    </small>
                    <div class="btn btn-sm btn-primary w-100">{{ __('companies.cta_visit_website') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Trust strip --}}
    <div class="trust-strip py-4 mb-2">
        <div class="trust-item"><i class="bi bi-search"></i>{{ __('companies.trust_smart_search') }}</div>
        <div class="trust-item"><i class="bi bi-grid-3x3-gap"></i>{{ __('companies.trust_wide_selection') }}</div>
        <div class="trust-item"><i class="bi bi-patch-check"></i>{{ __('companies.trust_updated_data') }}</div>
        <div class="trust-item"><i class="bi bi-lightning-charge"></i>{{ __('companies.trust_easy_fast') }}</div>
    </div>

    @else
    {{-- ── SEARCH RESULTS (tiered) ───────────────────────────────────── --}}

    @if($noExactMatchMessage)
    <div class="alert search-alert mb-4">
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
            @php
                $words    = preg_split('/\s+/', trim($company->company_name));
                $initials = strtoupper(mb_substr($words[0] ?? '', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="{{ $premium ? 'spotlight-card' : 'result-spotlight-card' }} h-100">
                    <div class="{{ $premium ? 'spotlight-cover' : 'result-spotlight-cover' }}">
                        @if($premium)
                        @php
                            $cover = $company->images->firstWhere('type', 'hero')
                                  ?? $company->images->firstWhere('type', 'cover')
                                  ?? $company->images->firstWhere('type', 'gallery');
                        @endphp
                        @if($cover)
                        <img src="{{ asset('storage/' . $cover->image_path) }}" alt="{{ $company->company_name }}">
                        @else
                        <div class="spotlight-icon"><i class="bi bi-building"></i></div>
                        @endif
                        @else
                        <div class="spotlight-icon"><i class="bi bi-building"></i></div>
                        @endif
                        @if($company->premium_badge)
                        <span class="spotlight-ribbon"><i class="bi bi-star-fill me-1"></i>{{ __('companies.badge_premium') }}</span>
                        @endif
                    </div>
                    <div class="{{ $premium ? 'spotlight-logo' : 'result-spotlight-logo' }}">
                        @if($company->logo_path)
                        <img src="{{ asset('storage/' . $company->logo_path) }}" alt="{{ $company->company_name }}">
                        @else
                        {{ $initials }}
                        @endif
                    </div>
                    <div class="p-3 pt-2 d-flex flex-column flex-grow-1">
                        <a href="{{ route('companies.show', $company) }}" class="text-decoration-none">
                            <h6 class="fw-semibold mb-1 text-dark text-truncate">{{ $company->company_name }}</h6>
                        </a>
                        @unless($premium)
                        <small class="text-muted d-block mb-2">{{ $company->organization_number }}</small>
                        @endunless
                        <div class="small text-muted mb-2 result-meta">
                            @if($company->industry_description)
                            <i class="bi bi-briefcase me-1"></i>{{ Str::limit($company->industry_description, 40) }}
                            @endif
                            @if($company->city)
                            <br><i class="bi bi-geo-alt me-1"></i>{{ $company->city }}@if($company->county), {{ $company->county }}@endif
                            @elseif($company->registered_address)
                            <br><i class="bi bi-geo-alt me-1"></i>{{ $company->registered_address }}
                            @endif
                        </div>
                        @if(!$premium && $company->is_highlighted)
                        <span class="badge badge-highlighted mb-2 align-self-start"><i class="bi bi-lightning me-1"></i>{{ __('companies.badge_highlighted') }}</span>
                        @endif
                        <div class="d-flex gap-2 mt-auto">
                            @if($premium)
                            <a href="{{ route('companies.show', $company) }}" class="btn btn-sm btn-primary w-100">
                                {{ __('companies.cta_view_profile') }}
                            </a>
                            @elseif($company->premium_badge)
                            <a href="{{ route('companies.show', $company) }}" class="btn btn-sm btn-primary w-100">
                                {{ __('companies.cta_view_profile') }}
                            </a>
                            @else
                            @if($company->phone)
                            <a href="tel:{{ $company->phone }}" class="btn btn-sm btn-outline-primary flex-fill">
                                <i class="bi bi-telephone me-1"></i>{{ __('companies.cta_call_short') }}
                            </a>
                            @endif
                            @if($company->website_url)
                            <a href="{{ $company->website_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary flex-fill">
                                {{ __('companies.cta_visit_website') }}
                            </a>
                            @elseif(!$company->phone)
                            <a href="{{ route('companies.show', $company) }}" class="btn btn-sm btn-primary flex-fill">
                                {{ __('companies.cta_view_profile') }}
                            </a>
                            @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endforeach

    @unless($anyResults)
    <div class="empty-state mb-4">
        <i class="bi bi-search"></i>
        {{ __('companies.no_results') }}
    </div>
    @endunless

    @if($exactTier && $exactTier['companies'] instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-4 d-flex justify-content-center">
        {{ $exactTier['companies']->links('pagination::bootstrap-5') }}
    </div>
    @endif

    @endif

</div>
@endsection

@push('scripts')
@if($isSearching)
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $('#industrySelect').select2({
        theme: 'bootstrap-5',
        placeholder: "{{ __('companies.industry_all') }}",
        allowClear: true,
        width: '100%'
    });
</script>
@endif
<script>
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
                    var icon = c.logo
                        ? '<img src="' + c.logo + '" alt="">'
                        : '<i class="bi bi-building" style="color:var(--brand-blue)"></i>';
                    return '<a class="sug-item" href="' + foretag + '/' + c.slug + '">' +
                        '<div class="sug-icon">' + icon + '</div>' +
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
