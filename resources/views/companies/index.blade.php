@extends('layouts.app')

@section('title', 'Sök Företag')
@section('meta_description', 'Sök bland svenska företag – hitta kontaktuppgifter, ekonomisk information och mer.')

@section('content')
<div class="container">

    {{-- Hero / search --}}
    <div class="row justify-content-center mb-4">
        <div class="col-lg-8 text-center py-4">
            <h1 class="fw-bold">Sök Företag</h1>
            <p class="text-muted">Hitta information om svenska företag snabbt och enkelt.</p>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('companies.index') }}" class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small text-muted">Sök</label>
                    <input type="text" name="q" class="form-control"
                           placeholder="Namn, org.nr, ort…" value="{{ request('q') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Län</label>
                    <select name="county" class="form-select">
                        <option value="">Alla län</option>
                        @foreach($counties as $c)
                        <option value="{{ $c }}" @selected(request('county') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Bransch</label>
                    <select name="industry" class="form-select">
                        <option value="">Alla branscher</option>
                        @foreach($industries as $code => $desc)
                        <option value="{{ $code }}" @selected(request('industry') === $code)>{{ $desc }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>Sök
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Results count --}}
    <p class="text-muted small mb-3">
        Visar {{ $companies->firstItem() }}–{{ $companies->lastItem() }}
        av {{ number_format($companies->total(), 0, ',', ' ') }} företag
    </p>

    {{-- Company cards --}}
    <div class="row g-3">
        @forelse($companies as $company)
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
                                <h6 class="mb-0 text-dark fw-semibold text-truncate">
                                    {{ $company->company_name }}
                                </h6>
                                <small class="text-muted">{{ $company->org_number }}</small>
                                <div class="mt-1">
                                    @if($company->premium_badge)
                                    <span class="badge badge-premium me-1">
                                        <i class="bi bi-star-fill me-1"></i>Premium
                                    </span>
                                    @endif
                                    @if($company->is_highlighted)
                                    <span class="badge badge-highlighted">
                                        <i class="bi bi-lightning me-1"></i>Utvald
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <hr class="my-2">
                        <div class="small text-muted">
                            @if($company->city)
                            <i class="bi bi-geo-alt me-1"></i>{{ $company->city }}
                            @if($company->county), {{ $company->county }}@endif
                            <br>
                            @endif
                            @if($company->industry_description)
                            <i class="bi bi-briefcase me-1"></i>{{ Str::limit($company->industry_description, 50) }}
                            @endif
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @empty
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>Inga företag hittades för din sökning.
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div class="mt-4 d-flex justify-content-center">
        {{ $companies->links('pagination::bootstrap-5') }}
    </div>

</div>
@endsection
