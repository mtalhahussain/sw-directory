@extends('layouts.app')

@section('title', $company->company_name)
@section('meta_description', $company->meta_description ?? $company->description)

@section('content')
<div class="container">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('companies.index') }}">Företag</a></li>
            <li class="breadcrumb-item active">{{ $company->company_name }}</li>
        </ol>
    </nav>

    <div class="row g-4">

        {{-- Left: main info --}}
        <div class="col-lg-8">

            {{-- Header card --}}
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if($company->logo_path)
                        <img src="{{ asset('storage/' . $company->logo_path) }}"
                             alt="{{ $company->company_name }}"
                             class="rounded" style="width:72px;height:72px;object-fit:contain;">
                        @else
                        <div class="rounded bg-light d-flex align-items-center justify-content-center"
                             style="width:72px;height:72px;flex-shrink:0;">
                            <i class="bi bi-building text-muted" style="font-size:2rem;"></i>
                        </div>
                        @endif

                        <div>
                            <h1 class="h3 mb-1 fw-bold">{{ $company->company_name }}</h1>
                            <div class="text-muted small mb-2">
                                <span class="me-3"><i class="bi bi-hash me-1"></i>{{ $company->org_number }}</span>
                                <span><i class="bi bi-tag me-1"></i>{{ $company->legal_form ?? '–' }}</span>
                            </div>
                            <div>
                                @if($company->premium_badge)
                                <span class="badge badge-premium me-1">
                                    <i class="bi bi-star-fill me-1"></i>Premium
                                </span>
                                @endif
                                @if($company->is_highlighted)
                                <span class="badge badge-highlighted me-1">
                                    <i class="bi bi-lightning me-1"></i>Utvald
                                </span>
                                @endif
                                <span class="badge @if($company->status === 'active') bg-success @else bg-secondary @endif">
                                    {{ ucfirst($company->status) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    @if($company->description)
                    <p class="mb-0">{{ $company->description }}</p>
                    @endif

                    @if($company->is_premium && $company->extended_description)
                    <hr>
                    <div class="text-body">{!! nl2br(e($company->extended_description)) !!}</div>
                    @endif
                </div>
            </div>

            {{-- Financials --}}
            @if($company->financials->count())
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-graph-up me-2 text-primary"></i>Ekonomi
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>År</th>
                                <th class="text-end">Nettoomsättning</th>
                                <th class="text-end">Rörelseresultat</th>
                                <th class="text-end">Årets resultat</th>
                                <th class="text-end">Soliditet</th>
                                <th class="text-end">Anställda</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($company->financials as $fin)
                            <tr>
                                <td class="fw-semibold">{{ $fin->period_start?->format('Y') }}</td>
                                <td class="text-end">{{ $fin->formatted_revenue }}</td>
                                <td class="text-end @if($fin->operating_profit < 0) text-danger @else text-success @endif">
                                    {{ $fin->operating_profit !== null ? number_format($fin->operating_profit, 0, ',', ' ') . ' kr' : '–' }}
                                </td>
                                <td class="text-end @if($fin->net_profit < 0) text-danger @else text-success @endif">
                                    {{ $fin->net_profit !== null ? number_format($fin->net_profit, 0, ',', ' ') . ' kr' : '–' }}
                                </td>
                                <td class="text-end">{{ $fin->equity_ratio !== null ? $fin->equity_ratio . ' %' : '–' }}</td>
                                <td class="text-end">{{ $fin->number_of_employees ?? '–' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- Gallery --}}
            @if($company->images->where('type', 'gallery')->count())
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-images me-2 text-primary"></i>Bilder
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach($company->images->where('type', 'gallery') as $img)
                        <div class="col-6 col-md-4">
                            <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? $img->caption }}"
                                 class="img-fluid rounded" loading="lazy">
                            @if($img->caption)
                            <p class="small text-muted mt-1 mb-0">{{ $img->caption }}</p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

        </div>

        {{-- Right: contact sidebar --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-info-circle me-2 text-primary"></i>Information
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
                    @if($company->industry_description)
                    <li class="list-group-item">
                        <i class="bi bi-briefcase me-2 text-muted"></i>
                        {{ $company->industry_description }}
                        @if($company->industry_code)
                        <br><small class="text-muted">SNI: {{ $company->industry_code }}</small>
                        @endif
                    </li>
                    @endif
                    @if($company->registered_date)
                    <li class="list-group-item">
                        <i class="bi bi-calendar me-2 text-muted"></i>
                        Registrerad: {{ $company->registered_date->format('Y-m-d') }}
                    </li>
                    @endif
                </ul>
            </div>
        </div>

    </div>
</div>
@endsection
