@extends('layouts.app')

@section('title', $company->company_name)
@section('meta_description', $company->meta_description ?? $company->description)

@section('content')
<div class="container">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('companies.index') }}">{{ __('companies.breadcrumb') }}</a></li>
            @if($breadcrumbCategory)
            <li class="breadcrumb-item">
                <a href="{{ route('companies.index', ['category' => $breadcrumbCategory['key']]) }}">
                    {{ __('companies.' . $breadcrumbCategory['lang_key']) }}
                </a>
            </li>
            @endif
            @if($company->sni_description ?: $company->industry_description)
            <li class="breadcrumb-item">
                <a href="{{ route('companies.index', ['q' => $company->sni_description ?: $company->industry_description]) }}">
                    {{ Str::limit($company->sni_description ?: $company->industry_description, 30) }}
                </a>
            </li>
            @endif
            @if($company->city)
            <li class="breadcrumb-item">
                <a href="{{ route('companies.index', ['city' => $company->city]) }}">{{ $company->city }}</a>
            </li>
            @endif
            <li class="breadcrumb-item active">{{ $company->company_name }}</li>
        </ol>
    </nav>

    {{-- ── Hero band ────────────────────────────────────────────────── --}}
    @php $heroImage = $company->images->firstWhere('type', 'hero'); @endphp
    <div class="profile-hero rounded-4 mb-4 position-relative overflow-hidden text-white d-flex align-items-end"
         style="background: var(--brand-dark);">
        @if($heroImage)
        <img src="{{ asset('storage/' . $heroImage->image_path) }}" alt="{{ $company->company_name }}"
             class="position-absolute top-0 start-0 w-100 h-100"
             style="object-fit:cover;">
        <div class="position-absolute top-0 start-0 w-100 h-100"
             style="background: linear-gradient(to top, rgba(0,0,0,.88) 0%, rgba(0,0,0,.55) 40%, transparent 75%);"></div>
        @endif

        <div class="p-4 p-md-5 position-relative w-100" style="max-width: 720px; z-index:1;">
            <div class="d-flex align-items-center gap-3 mb-3">
                @if($company->logo_path)
                <img src="{{ asset('storage/' . $company->logo_path) }}"
                     alt="{{ $company->company_name }}"
                     class="rounded bg-white p-2" style="width:72px;height:72px;object-fit:contain;">
                @else
                <div class="rounded bg-white bg-opacity-25 d-flex align-items-center justify-content-center"
                     style="width:72px;height:72px;flex-shrink:0;">
                    <i class="bi bi-building" style="font-size:2rem;"></i>
                </div>
                @endif
                <div>
                    <h1 class="h3 mb-1 fw-bold">
                        {{ $company->company_name }}
                        @if($company->premium_badge)
                        <i class="bi bi-patch-check-fill text-info ms-1" style="font-size:1.1rem;"></i>
                        @endif
                    </h1>
                    @if($company->industry_description)
                    <div class="text-white-50 hero-description" id="hero-industry-desc-text">{{ $company->industry_description }}</div>
                    <button type="button" class="btn btn-link btn-sm text-white-50 p-0" id="hero-industry-desc-toggle"
                            data-label-more="{{ __('companies.show_more') }}"
                            data-label-less="{{ __('companies.show_less') }}"
                            onclick="
                                const el = document.getElementById('hero-industry-desc-text');
                                const expanded = el.classList.toggle('expanded');
                                this.textContent = expanded ? this.dataset.labelLess : this.dataset.labelMore;
                            ">{{ __('companies.show_more') }}</button>
                    @endif
                    @if(($googleReviews['available'] ?? false) && $googleReviews['rating'] !== null)
                    <div class="small mt-1">
                        @php $heroStars = max(0, min(5, (int) round($googleReviews['rating']))); @endphp
                        <span class="text-warning">{{ str_repeat('★', $heroStars) }}</span>
                        {{ $googleReviews['rating'] }} ({{ $googleReviews['total_ratings'] }} {{ __('companies.section_reviews') }})
                    </div>
                    @endif
                </div>
            </div>

            <div class="small text-white-50 mb-3 d-flex flex-wrap gap-3">
                @if($company->city)
                <span><i class="bi bi-geo-alt me-1"></i>{{ $company->city }}@if($company->county), {{ $company->county }}@endif</span>
                @endif
                @if($company->today_opening_hour)
                <span>
                    <i class="bi bi-clock me-1"></i>
                    @if(!$company->today_opening_hour->is_closed)
                        {{ __('companies.open_today') }} {{ substr($company->today_opening_hour->open_time, 0, 5) }}–{{ substr($company->today_opening_hour->close_time, 0, 5) }}
                    @else
                        {{ __('companies.closed_today') }}
                    @endif
                </span>
                @endif
                @if($company->premium_badge)
                <span><i class="bi bi-patch-check me-1"></i>{{ __('companies.verified_company') }}</span>
                @endif
            </div>

            @if($company->description)
            <p class="mb-4">{{ $company->description }}</p>
            @endif

            <div class="d-flex flex-wrap gap-2">
                <a href="#kontakta-oss" class="btn btn-light fw-semibold">
                    <i class="bi bi-send me-1"></i>{{ __('companies.cta_contact') }}
                </a>
                @if($company->phone)
                <a href="tel:{{ $company->phone }}" class="btn btn-outline-light">
                    <i class="bi bi-telephone me-1"></i>{{ __('companies.cta_call', ['phone' => $company->phone]) }}
                </a>
                @endif
                @if($company->website_url)
                <a href="{{ $company->website_url }}" target="_blank" rel="noopener" class="btn btn-outline-light">
                    <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('companies.cta_website') }}
                </a>
                @endif
                <button type="button" class="btn btn-outline-light" data-favorite-toggle
                        data-slug="{{ $company->slug }}" data-name="{{ $company->company_name }}"
                        data-city="{{ $company->city }}" data-industry="{{ $company->industry_description }}"
                        data-logo="{{ $company->logo_path ? asset('storage/' . $company->logo_path) : '' }}">
                    <i class="bi bi-heart me-1"></i>{{ __('favorites.save_btn') }}
                </button>
            </div>
        </div>
    </div>

    {{-- ── USP strip ────────────────────────────────────────────────── --}}
    <div class="row g-3 mb-4 text-center">
        @foreach([
            ['icon' => 'bi-lightning-charge', 'title' => __('companies.usp_fast_help_title'), 'desc' => __('companies.usp_fast_help_desc')],
            ['icon' => 'bi-tag', 'title' => __('companies.usp_fixed_price_title'), 'desc' => __('companies.usp_fixed_price_desc')],
            ['icon' => 'bi-gear', 'title' => __('companies.usp_equipment_title'), 'desc' => __('companies.usp_equipment_desc')],
            ['icon' => 'bi-shield-check', 'title' => __('companies.usp_guarantee_title'), 'desc' => __('companies.usp_guarantee_desc')],
        ] as $usp)
        <div class="col-6 col-md-3">
            <div class="p-3">
                <i class="bi {{ $usp['icon'] }} text-primary fs-3 d-block mb-2"></i>
                <div class="fw-semibold small">{{ $usp['title'] }}</div>
                <div class="text-muted small">{{ $usp['desc'] }}</div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-lg-8">

            {{-- Om företaget --}}
            @php $aboutPhoto = $company->images->firstWhere('type', 'gallery'); @endphp
            @if($company->description || $company->extended_description)
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-building me-2 text-primary"></i>{{ __('companies.section_about') }}
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-start">
                        <div class="{{ $aboutPhoto ? 'col-md-7' : 'col-12' }}">
                            @if($company->description)
                            <p class="mb-0">{{ $company->description }}</p>
                            @endif
                            @if($company->extended_description)
                            <hr>
                            <div class="text-body">{!! nl2br(e($company->extended_description)) !!}</div>
                            @endif
                        </div>
                        @if($aboutPhoto)
                        <div class="col-md-5">
                            <img src="{{ asset('storage/' . $aboutPhoto->image_path) }}" alt="{{ $company->company_name }}"
                                 class="rounded w-100" style="max-height:180px; object-fit:cover;">
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Våra tjänster --}}
            @if($company->services->isNotEmpty())
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-tools me-2 text-primary"></i>{{ __('companies.section_services') }}
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach($company->services as $service)
                        <div class="col-6 col-md-3">
                            <i class="bi {{ $service->icon ?? 'bi-check-circle' }} text-primary fs-3 d-block mb-2"></i>
                            <div class="fw-semibold small">{{ $service->title }}</div>
                            @if($service->description)
                            <div class="small text-muted" id="service-desc-short-{{ $service->id }}">
                                {{ \Illuminate\Support\Str::limit($service->description, 60) }}
                            </div>
                            @if(strlen($service->description) > 60)
                            <div class="small text-muted collapse" id="service-desc-full-{{ $service->id }}">
                                {{ $service->description }}
                            </div>
                            <a href="#service-desc-full-{{ $service->id }}" class="small fw-semibold text-decoration-none"
                               data-bs-toggle="collapse" role="button"
                               onclick="document.getElementById('service-desc-short-{{ $service->id }}').classList.toggle('d-none')">
                                {{ __('companies.read_more') }}
                            </a>
                            @endif
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <div class="row g-4 mb-4">
                {{-- Vi hjälper --}}
                @if($company->client_types_list)
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-semibold">{{ __('companies.section_we_help') }}</div>
                        <ul class="list-group list-group-flush">
                            @foreach($company->client_types_list as $clientType)
                            <li class="list-group-item"><i class="bi bi-check-lg text-success me-2"></i>{{ $clientType }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @endif

                {{-- Lead capture --}}
                <div class="{{ $company->client_types_list ? 'col-md-7' : 'col-12' }}">
                    <div class="card border-0 shadow-sm h-100" id="kontakta-oss">
                        <div class="card-body text-white" style="background: var(--brand-blue); border-radius: .375rem;">
                            <h5 class="fw-bold mb-1">{{ __('companies.lead_form_title') }}</h5>
                            <p class="mb-3">{{ __('companies.lead_form_subtitle') }}</p>

                            @if(session('lead_success'))
                            <div class="alert alert-success py-2 small">{{ session('lead_success') }}</div>
                            @endif

                            <form method="POST" action="{{ route('companies.leads.store', $company->slug) }}">
                                @csrf
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <input type="text" name="name" class="form-control form-control-sm @error('name') is-invalid @enderror"
                                               placeholder="{{ __('companies.lead_name_placeholder') }}" value="{{ old('name') }}">
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="contact" class="form-control form-control-sm @error('contact') is-invalid @enderror"
                                               placeholder="{{ __('companies.lead_contact_placeholder') }}" value="{{ old('contact') }}">
                                        @error('contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <textarea name="message" rows="6" class="form-control form-control-sm @error('message') is-invalid @enderror"
                                                  style="resize:none;" placeholder="{{ __('companies.lead_message_placeholder') }}">{{ old('message') }}</textarea>
                                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-light btn-sm fw-semibold">{{ __('companies.lead_submit_btn') }}</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            @include('companies.partials._reviews', ['company' => $company, 'googleReviews' => $googleReviews])

            {{-- Financials --}}
            @include('companies.partials._financials', ['company' => $company])

            {{-- Verksamhetsområde --}}
            @if($company->service_areas_list)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-signpost-split me-2 text-primary"></i>{{ __('companies.section_service_areas') }}
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-2">{{ __('companies.service_areas_desc', ['city' => $company->city]) }}</p>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($company->service_areas_list as $area)
                        <span class="badge rounded-pill text-bg-light border">
                            <i class="bi bi-geo-alt me-1"></i>{{ $area }}
                        </span>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- Hitta hit --}}
            @include('companies.partials._map', ['company' => $company])

        </div>
        <div class="col-lg-4">

            {{-- Kontaktuppgifter --}}
            @php
                $formatTime = fn ($time) => \Illuminate\Support\Carbon::parse($time)->format('g:i A');
                $socialStyles = [
                    'facebook'  => ['icon' => 'bi-facebook',  'bg' => '#1877F2'],
                    'instagram' => ['icon' => 'bi-instagram', 'bg' => '#E1306C'],
                    'linkedin'  => ['icon' => 'bi-linkedin',  'bg' => '#0A66C2'],
                    'google'    => ['icon' => 'bi-google',    'bg' => '#4285F4'],
                ];
            @endphp
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-info-circle me-2 text-primary"></i>{{ __('companies.section_info') }}
                </div>
                <div class="card-body d-flex flex-column gap-3">
                    @if($company->street_address)
                    <div class="d-flex gap-2">
                        <i class="bi bi-geo-alt text-primary mt-1"></i>
                        <div>
                            {{ $company->street_address }}<br>
                            {{ $company->postal_code }} {{ $company->city }}<br>
                            @if($company->municipality)<small class="text-muted">{{ $company->municipality }}, {{ $company->county }}</small>@endif
                        </div>
                    </div>
                    @elseif($company->registered_address)
                    <div class="d-flex gap-2">
                        <i class="bi bi-geo-alt text-primary mt-1"></i>
                        <div>{{ $company->registered_address }}</div>
                    </div>
                    @endif
                    @if($company->phone)
                    <div class="d-flex gap-2">
                        <i class="bi bi-telephone text-primary"></i>
                        <a href="tel:{{ $company->phone }}">{{ $company->phone }}</a>
                    </div>
                    @endif
                    @if($company->email)
                    <div class="d-flex gap-2">
                        <i class="bi bi-envelope text-primary"></i>
                        <a href="mailto:{{ $company->email }}">{{ $company->email }}</a>
                    </div>
                    @endif
                    @if($company->website_url)
                    <div class="d-flex gap-2">
                        <i class="bi bi-globe text-primary"></i>
                        <a href="{{ $company->website_url }}" target="_blank" rel="noopener">
                            {{ parse_url($company->website_url, PHP_URL_HOST) }}
                            <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                        </a>
                    </div>
                    @endif
                    @if($company->openingHours->isNotEmpty())
                    <div class="d-flex gap-2">
                        <i class="bi bi-clock text-primary"></i>
                        <div>
                            @if($company->today_opening_hour && !$company->today_opening_hour->is_closed)
                                {{ __('companies.open_today') }} {{ $formatTime($company->today_opening_hour->open_time) }}–{{ $formatTime($company->today_opening_hour->close_time) }}
                            @else
                                {{ __('companies.closed_today') }}
                            @endif
                            <a class="ms-1 small" data-bs-toggle="collapse" href="#opening-hours-week" role="button">{{ __('companies.show_all_hours') }}</a>
                            <div class="collapse mt-2" id="opening-hours-week">
                                @foreach($company->openingHours as $hour)
                                <div class="d-flex justify-content-between small">
                                    <span>{{ __('companies.day_' . $hour->day_of_week) }}</span>
                                    <span>{{ $hour->is_closed ? __('companies.closed') : $formatTime($hour->open_time).'–'.$formatTime($hour->close_time) }}</span>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($company->socials->whereNotNull('url')->isNotEmpty())
                    <div class="d-flex gap-2">
                        @foreach($company->socials->whereNotNull('url') as $social)
                        @php $style = $socialStyles[$social->platform] ?? ['icon' => 'bi-link-45deg', 'bg' => '#6c757d']; @endphp
                        <a href="{{ $social->url }}" target="_blank" rel="noopener"
                           class="d-flex align-items-center justify-content-center rounded-circle text-white"
                           style="width:34px; height:34px; background:{{ $style['bg'] }};">
                            <i class="bi {{ $style['icon'] }}"></i>
                        </a>
                        @endforeach
                    </div>
                    @endif
                    @if($company->industry_description)
                    <div class="d-flex gap-2">
                        <i class="bi bi-briefcase text-primary"></i>
                        <div>
                            {{ $company->industry_description }}
                            @if($company->industry_code)
                            <br><small class="text-muted">SNI: {{ $company->industry_code }}</small>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Board & Management --}}
            @include('companies.partials._board_management', ['company' => $company])

            {{-- Certifieringar --}}
            @if($company->certifications->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">{{ __('companies.section_certifications') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach($company->certifications as $cert)
                    <li class="list-group-item">
                        <i class="bi {{ $cert->icon ?? 'bi-patch-check' }} text-success me-2"></i>{{ $cert->title }}
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @include('companies.partials._gallery', ['company' => $company])

            {{-- Vanliga frågor --}}
            @if($company->faqs->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">{{ __('companies.section_faq') }}</div>
                <div class="accordion accordion-flush" id="faqAccordion">
                    @foreach($company->faqs as $faq)
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#faq-{{ $faq->id }}" aria-expanded="false" aria-controls="faq-{{ $faq->id }}">
                                {{ $faq->question }}
                            </button>
                        </h2>
                        <div id="faq-{{ $faq->id }}" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body small">{{ $faq->answer }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
    </div>

</div>

@push('styles')
<style>
    .profile-hero { min-height: 260px; }
    @media (min-width: 768px) {
        .profile-hero { min-height: 440px; }
    }
    .hero-description {
        display: -webkit-box;
        -webkit-line-clamp: 5;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .hero-description.expanded {
        -webkit-line-clamp: unset;
        display: block;
        overflow: visible;
    }
</style>
@endpush
@endsection
