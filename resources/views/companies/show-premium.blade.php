@extends('layouts.app')

@section('title', $company->company_name)
@section('meta_description', $company->meta_description ?? $company->description)

@section('content')
<div class="container">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('companies.index') }}">{{ __('companies.breadcrumb') }}</a></li>
            <li class="breadcrumb-item active">{{ $company->company_name }}</li>
        </ol>
    </nav>

    {{-- ── Hero band ────────────────────────────────────────────────── --}}
    @php $heroImage = $company->images->firstWhere('type', 'hero'); @endphp
    <div class="rounded-4 mb-4 position-relative overflow-hidden text-white"
         style="background: var(--brand-dark); min-height: 320px;">
        @if($heroImage)
        <img src="{{ asset('storage/' . $heroImage->image_path) }}" alt="{{ $company->company_name }}"
             class="position-absolute top-0 end-0 h-100 d-none d-md-block"
             style="width:55%; object-fit:cover; opacity:0.85;">
        @endif

        <div class="p-4 p-md-5 position-relative" style="max-width: 640px;">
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
                    <div class="text-white-50">{{ $company->industry_description }}</div>
                    @endif
                    @if($company->reviews_count)
                    <div class="small mt-1">
                        <span class="text-warning">{{ str_repeat('★', round($company->average_rating)) }}</span>
                        {{ $company->average_rating }} ({{ $company->reviews_count }} omdömen)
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
            @if($company->description || $company->extended_description)
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-building me-2 text-primary"></i>Om företaget
                </div>
                <div class="card-body">
                    @if($company->description)
                    <p class="mb-0">{{ $company->description }}</p>
                    @endif
                    @if($company->extended_description)
                    <hr>
                    <div class="text-body">{!! nl2br(e($company->extended_description)) !!}</div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Våra tjänster --}}
            @if($company->services->isNotEmpty())
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-tools me-2 text-primary"></i>Våra tjänster
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach($company->services as $service)
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <i class="bi {{ $service->icon ?? 'bi-check-circle' }} text-primary fs-4"></i>
                                <div>
                                    <div class="fw-semibold">{{ $service->title }}</div>
                                    @if($service->description)
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($service->description, 100) }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- Lead capture --}}
            <div class="card border-0 shadow-sm mb-4" id="kontakta-oss">
                <div class="card-body text-white" style="background: var(--brand-blue); border-radius: .375rem;">
                    <h5 class="fw-bold mb-1">Behöver du hjälp?</h5>
                    <p class="mb-3">Fyll i formuläret så hör vi av oss så snart vi kan.</p>

                    @if(session('lead_success'))
                    <div class="alert alert-success py-2 small">{{ session('lead_success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('companies.leads.store', $company->slug) }}">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-6">
                                <input type="text" name="name" class="form-control form-control-sm @error('name') is-invalid @enderror"
                                       placeholder="Ditt namn" value="{{ old('name') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="contact" class="form-control form-control-sm @error('contact') is-invalid @enderror"
                                       placeholder="Telefon eller e-post" value="{{ old('contact') }}">
                                @error('contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <textarea name="message" rows="2" class="form-control form-control-sm @error('message') is-invalid @enderror"
                                          placeholder="Vad behöver du hjälp med?">{{ old('message') }}</textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-light btn-sm fw-semibold">Kontakta oss</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @include('companies.partials._reviews', ['company' => $company])

            {{-- Hitta hit --}}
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

        </div>
        <div class="col-lg-4">

            {{-- Kontaktuppgifter --}}
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-info-circle me-2 text-primary"></i>{{ __('companies.section_info') }}
                </div>
                <ul class="list-group list-group-flush">
                    @if($company->street_address)
                    <li class="list-group-item d-flex gap-2">
                        <i class="bi bi-geo-alt text-muted mt-1"></i>
                        <div>
                            {{ $company->street_address }}<br>
                            {{ $company->postal_code }} {{ $company->city }}<br>
                            @if($company->municipality)<small class="text-muted">{{ $company->municipality }}, {{ $company->county }}</small>@endif
                        </div>
                    </li>
                    @elseif($company->registered_address)
                    <li class="list-group-item d-flex gap-2">
                        <i class="bi bi-geo-alt text-muted mt-1"></i>
                        <div>{{ $company->registered_address }}</div>
                    </li>
                    @endif
                    @if($company->phone)
                    <li class="list-group-item">
                        <i class="bi bi-telephone me-2 text-muted"></i>
                        <a href="tel:{{ $company->phone }}">{{ $company->phone }}</a>
                    </li>
                    @endif
                    @if($company->email)
                    <li class="list-group-item">
                        <i class="bi bi-envelope me-2 text-muted"></i>
                        <a href="mailto:{{ $company->email }}">{{ $company->email }}</a>
                    </li>
                    @endif
                    @if($company->website_url)
                    <li class="list-group-item">
                        <i class="bi bi-globe me-2 text-muted"></i>
                        <a href="{{ $company->website_url }}" target="_blank" rel="noopener">
                            {{ parse_url($company->website_url, PHP_URL_HOST) }}
                            <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                        </a>
                    </li>
                    @endif
                    @if($company->openingHours->isNotEmpty())
                    <li class="list-group-item">
                        <i class="bi bi-clock me-2 text-muted"></i>
                        @if($company->today_opening_hour && !$company->today_opening_hour->is_closed)
                            {{ __('companies.open_today') }} {{ substr($company->today_opening_hour->open_time, 0, 5) }}–{{ substr($company->today_opening_hour->close_time, 0, 5) }}
                        @else
                            {{ __('companies.closed_today') }}
                        @endif
                        <a class="ms-1 small" data-bs-toggle="collapse" href="#opening-hours-week" role="button">Visa alla tider ▾</a>
                        <div class="collapse mt-2" id="opening-hours-week">
                            @php $dayNames = ['Måndag', 'Tisdag', 'Onsdag', 'Torsdag', 'Fredag', 'Lördag', 'Söndag']; @endphp
                            @foreach($company->openingHours as $hour)
                            <div class="d-flex justify-content-between small">
                                <span>{{ $dayNames[$hour->day_of_week] }}</span>
                                <span>{{ $hour->is_closed ? 'Stängt' : substr($hour->open_time, 0, 5).'–'.substr($hour->close_time, 0, 5) }}</span>
                            </div>
                            @endforeach
                        </div>
                    </li>
                    @endif
                    @if($company->socials->whereNotNull('url')->isNotEmpty())
                    <li class="list-group-item">
                        @php $socialIcons = ['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'linkedin' => 'bi-linkedin', 'google' => 'bi-google']; @endphp
                        @foreach($company->socials->whereNotNull('url') as $social)
                        <a href="{{ $social->url }}" target="_blank" rel="noopener" class="me-2 text-dark">
                            <i class="bi {{ $socialIcons[$social->platform] ?? 'bi-link-45deg' }} fs-5"></i>
                        </a>
                        @endforeach
                    </li>
                    @endif
                    @if($company->industry_description)
                    <li class="list-group-item">
                        <i class="bi bi-briefcase me-2 text-muted"></i>
                        {{ $company->industry_description }}
                        @if($company->industry_code)
                        <br><small class="text-muted">SNI: {{ $company->industry_code }}</small>
                        @endif
                    </li>
                    @endif
                </ul>
            </div>

            {{-- Certifieringar --}}
            @if($company->certifications->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Certifieringar &amp; försäkringar</div>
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
                <div class="card-header bg-white fw-semibold">Vanliga frågor</div>
                <div class="accordion accordion-flush" id="faqAccordion">
                    @foreach($company->faqs as $faq)
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#faq-{{ $faq->id }}">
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
@endsection
