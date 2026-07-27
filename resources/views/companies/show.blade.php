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
                                <span class="me-3"><i class="bi bi-hash me-1"></i>{{ $company->organization_number }}</span>
                                <span><i class="bi bi-tag me-1"></i>{{ $company->legal_form ?? '–' }}</span>
                            </div>
                            <div>
                                @if($company->premium_badge)
                                <span class="badge badge-premium me-1">
                                    <i class="bi bi-star-fill me-1"></i>{{ __('companies.badge_premium') }}
                                </span>
                                @endif
                                @if($company->is_highlighted)
                                <span class="badge badge-highlighted me-1">
                                    <i class="bi bi-lightning me-1"></i>{{ __('companies.badge_highlighted') }}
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

                    @if($company->extended_description)
                    <hr>
                    <div class="text-body">{!! nl2br(e($company->extended_description)) !!}</div>
                    @endif
                </div>
            </div>

            {{-- Financials --}}
            @if($company->financials->count())
            @php $latestFin = $company->financials->sortByDesc('period_start')->first(); @endphp
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold py-3">
                    <i class="bi bi-graph-up me-2 text-primary"></i>{{ __('companies.section_financials') }}
                    @if($latestFin->period_start)
                    <span class="text-muted fw-normal small ms-2">– {{ __('companies.fin_latest') }} {{ $latestFin->period_start->format('Y') }}</span>
                    @endif
                </div>

                {{-- KPI summary cards (latest year) --}}
                <div class="card-body pb-0">
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center" style="background:#f0f7ff;">
                                <div class="small text-muted mb-1">{{ __('companies.fin_revenue') }}</div>
                                <div class="fw-bold fs-6" style="color:var(--brand-blue)">{{ $latestFin->formatted_revenue }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center" style="background:#f0f7ff;">
                                <div class="small text-muted mb-1">{{ __('companies.fin_operating') }}</div>
                                <div class="fw-bold fs-6 {{ $latestFin->operating_profit < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $latestFin->operating_profit !== null ? number_format($latestFin->operating_profit, 0, ',', ' ').' kr' : '–' }}
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center" style="background:#f0f7ff;">
                                <div class="small text-muted mb-1">{{ __('companies.fin_net') }}</div>
                                <div class="fw-bold fs-6 {{ $latestFin->net_profit < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $latestFin->net_profit !== null ? number_format($latestFin->net_profit, 0, ',', ' ').' kr' : '–' }}
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center" style="background:#f0f7ff;">
                                <div class="small text-muted mb-1">{{ __('companies.fin_equity') }}</div>
                                <div class="fw-bold fs-6" style="color:var(--brand-blue)">
                                    {{ $latestFin->equity_ratio !== null ? $latestFin->equity_ratio.' %' : '–' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($latestFin->total_assets || $latestFin->total_equity || $latestFin->profit_margin !== null || $latestFin->number_of_employees)
                    <div class="row g-3 mb-3">
                        @if($latestFin->total_assets)
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center bg-light">
                                <div class="small text-muted mb-1">{{ __('companies.fin_total_assets') }}</div>
                                <div class="fw-semibold small">{{ number_format($latestFin->total_assets, 0, ',', ' ').' kr' }}</div>
                            </div>
                        </div>
                        @endif
                        @if($latestFin->total_equity)
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center bg-light">
                                <div class="small text-muted mb-1">{{ __('companies.fin_total_equity') }}</div>
                                <div class="fw-semibold small">{{ number_format($latestFin->total_equity, 0, ',', ' ').' kr' }}</div>
                            </div>
                        </div>
                        @endif
                        @if($latestFin->profit_margin !== null)
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center bg-light">
                                <div class="small text-muted mb-1">{{ __('companies.fin_profit_margin') }}</div>
                                <div class="fw-semibold small {{ $latestFin->profit_margin < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $latestFin->profit_margin.' %' }}
                                </div>
                            </div>
                        </div>
                        @endif
                        @if($latestFin->number_of_employees)
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-3 text-center bg-light">
                                <div class="small text-muted mb-1">{{ __('companies.fin_employees') }}</div>
                                <div class="fw-semibold small">{{ $latestFin->number_of_employees }}</div>
                            </div>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>

                {{-- Historical trend table --}}
                @if($company->financials->count() > 1)
                <div class="card-body pt-0">
                    <p class="small text-muted mb-2 fw-semibold">{{ __('companies.fin_history') }}</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('companies.fin_year') }}</th>
                                    <th class="text-end">{{ __('companies.fin_revenue') }}</th>
                                    <th class="text-end">{{ __('companies.fin_operating') }}</th>
                                    <th class="text-end">{{ __('companies.fin_net') }}</th>
                                    <th class="text-end">{{ __('companies.fin_equity') }}</th>
                                    <th class="text-end">{{ __('companies.fin_employees') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($company->financials->sortByDesc('period_start') as $fin)
                                <tr>
                                    <td class="fw-semibold">{{ $fin->period_start?->format('Y') }}</td>
                                    <td class="text-end">{{ $fin->formatted_revenue }}</td>
                                    <td class="text-end {{ $fin->operating_profit < 0 ? 'text-danger' : ($fin->operating_profit > 0 ? 'text-success' : '') }}">
                                        {{ $fin->operating_profit !== null ? number_format($fin->operating_profit, 0, ',', ' ').' kr' : '–' }}
                                    </td>
                                    <td class="text-end {{ $fin->net_profit < 0 ? 'text-danger' : ($fin->net_profit > 0 ? 'text-success' : '') }}">
                                        {{ $fin->net_profit !== null ? number_format($fin->net_profit, 0, ',', ' ').' kr' : '–' }}
                                    </td>
                                    <td class="text-end">{{ $fin->equity_ratio !== null ? $fin->equity_ratio.' %' : '–' }}</td>
                                    <td class="text-end">{{ $fin->number_of_employees ?? '–' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>
            @endif

            {{-- Gallery --}}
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

            {{-- ── Reviews ──────────────────────────────────────────────────────── --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-star-half me-2 text-warning"></i>Omdömen
                    @if($company->reviews_count)
                    <span class="badge bg-warning text-dark ms-1">{{ $company->average_rating }} ({{ $company->reviews_count }})</span>
                    @endif
                </div>
                <div class="card-body">
                    @forelse($company->approvedReviews as $review)
                    <div class="mb-3 pb-3 @if(!$loop->last) border-bottom @endif">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $review->author_name }}</strong>
                            <span class="text-warning">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        </div>
                        <p class="mb-0 small text-muted">{{ $review->comment }}</p>
                    </div>
                    @empty
                    <p class="text-muted small mb-3">Det finns inga omdömen ännu. Bli först med att lämna ett omdöme!</p>
                    @endforelse

                    <hr>

                    @if(session('success'))
                    <div class="alert alert-success py-2 small">{{ session('success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('companies.reviews.store', $company->slug) }}">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-6">
                                <input type="text" name="author_name" class="form-control form-control-sm @error('author_name') is-invalid @enderror"
                                       placeholder="Ditt namn" value="{{ old('author_name') }}">
                                @error('author_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <select name="rating" class="form-select form-select-sm @error('rating') is-invalid @enderror">
                                    @for($i = 5; $i >= 1; $i--)
                                    <option value="{{ $i }}" @selected(old('rating') == $i)>{{ str_repeat('★', $i) }}</option>
                                    @endfor
                                </select>
                                @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <textarea name="comment" rows="2" class="form-control form-control-sm @error('comment') is-invalid @enderror"
                                          placeholder="Skriv ditt omdöme…">{{ old('comment') }}</textarea>
                                @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-sm btn-primary">Skicka omdöme</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        {{-- Right: contact sidebar --}}
        <div class="col-lg-4">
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
                        {{ __('companies.registered') }}: {{ $company->registered_date->format('Y-m-d') }}
                    </li>
                    @endif
                </ul>
            </div>
        </div>

    </div>
</div>
@endsection
