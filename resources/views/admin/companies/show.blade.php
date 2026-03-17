@extends('layouts.admin')

@section('title', $company->company_name)

@section('content')

{{-- ── Top bar ──────────────────────────────────────────────────────────── --}}
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
        </a>
        @if($company->logo_path)
        <img src="{{ asset('storage/'.$company->logo_path) }}" class="rounded" style="width:48px;height:48px;object-fit:contain;" alt="">
        @endif
        <div>
            <h5 class="mb-0 fw-bold">{{ $company->company_name }}</h5>
            <div class="text-muted small">{{ $company->organization_number }}
                @if($company->legal_form) &middot; {{ $company->legal_form }} @endif
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('companies.show', $company->slug) }}" target="_blank"
           class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-box-arrow-up-right me-1"></i>Publik sida
        </a>
        <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-sm btn-primary">
            <i class="bi bi-pencil me-1"></i>Redigera
        </a>
        @if(!$company->trashed())
        <form method="POST" action="{{ route('admin.companies.destroy', $company) }}"
              onsubmit="return confirm('Arkivera företaget?')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-archive me-1"></i>Arkivera
            </button>
        </form>
        @else
        <form method="POST" action="{{ route('admin.companies.restore', $company->id) }}">
            @csrf
            <button class="btn btn-sm btn-outline-success">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Återställ
            </button>
        </form>
        @endif
    </div>
</div>

{{-- ── Status badges ────────────────────────────────────────────────────── --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    <span class="badge fs-6 @if($company->status==='active') bg-success @else bg-secondary @endif">
        {{ ucfirst($company->status) }}
    </span>
    @if($company->is_premium)
    <span class="badge fs-6 badge-premium"><i class="bi bi-star-fill me-1"></i>Premium</span>
    @endif
    @if($company->premium_badge)
    <span class="badge fs-6 bg-warning text-dark"><i class="bi bi-award-fill me-1"></i>Badge</span>
    @endif
    @if($company->is_highlighted)
    <span class="badge fs-6 badge-highlighted"><i class="bi bi-lightning-fill me-1"></i>Utvald</span>
    @endif
    <span class="badge fs-6 bg-light text-dark border">
        Prio: {{ $company->priority_order }}
    </span>
</div>

{{-- ── Quick toggles ────────────────────────────────────────────────────── --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold small text-uppercase text-muted">Snabbkontroller</div>
    <div class="card-body d-flex flex-wrap gap-3">
        @foreach([
            ['field'=>'is_premium',     'icon'=>'star-fill',     'label'=>'Premium',  'color'=>'warning', 'value'=>$company->is_premium],
            ['field'=>'premium_badge',  'icon'=>'award-fill',    'label'=>'Badge',    'color'=>'warning', 'value'=>$company->premium_badge],
            ['field'=>'is_highlighted', 'icon'=>'lightning-fill','label'=>'Utvald',   'color'=>'primary', 'value'=>$company->is_highlighted],
        ] as $t)
        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="field" value="{{ $t['field'] }}">
            <button type="submit" class="btn btn-sm {{ $t['value'] ? 'btn-'.$t['color'] : 'btn-outline-'.$t['color'] }}">
                <i class="bi bi-{{ $t['icon'] }} me-1"></i>{{ $t['label'] }}
                <span class="badge {{ $t['value'] ? 'bg-white text-dark' : 'bg-'.($t['color']).'' }} ms-1">
                    {{ $t['value'] ? 'PÅ' : 'AV' }}
                </span>
            </button>
        </form>
        @endforeach
    </div>
</div>

<div class="row g-4">

    {{-- ── Left column ──────────────────────────────────────────────────── --}}
    <div class="col-lg-8">

        {{-- Company info --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Uppgifter</div>
            <div class="card-body">
                <div class="row g-0">
                    @php
                    $fields = [
                        'Adress'      => $company->full_address ?: '–',
                        'Telefon'     => $company->phone ?? '–',
                        'E-post'      => $company->email ?? '–',
                        'Webbplats'   => $company->website_url ?? '–',
                        'SNI-kod'     => $company->sni_code ?? '–',
                        'Bransch'     => $company->industry_description ?? '–',
                        'Anställda'   => $company->financials->first()?->number_of_employees ?? '–',
                        'Omsättning'  => $company->financials->first()?->net_revenue ? number_format($company->financials->first()->net_revenue,0,',',' ').' kr' : '–',
                        'Registrerad' => $company->registration_date?->format('Y-m-d') ?? '–',
                        'Slug'        => $company->slug,
                    ];
                    @endphp
                    @foreach($fields as $label => $val)
                    <div class="col-sm-6 py-2 @if(!$loop->last) border-bottom @endif">
                        <div class="small text-muted">{{ $label }}</div>
                        <div class="fw-medium">
                            @if($label === 'Webbplats' && $val !== '–')
                                <a href="{{ $val }}" target="_blank">{{ $val }}</a>
                            @else
                                {{ $val }}
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Description --}}
        @if($company->description || $company->extended_description)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Beskrivning</div>
            <div class="card-body">
                @if($company->description)
                <p class="mb-0">{{ $company->description }}</p>
                @endif
                @if($company->extended_description)
                <hr>
                <p class="small text-muted mb-1"><i class="bi bi-star-fill text-warning me-1"></i>Utökad (Premium)</p>
                <div>{!! nl2br(e($company->extended_description)) !!}</div>
                @endif
            </div>
        </div>
        @endif

        {{-- Financials --}}
        @if($company->financials->count())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-graph-up me-2 text-primary"></i>Finansiella poster
                <span class="badge bg-secondary ms-1">{{ $company->financials->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>År</th>
                            <th class="text-end">Omsättning</th>
                            <th class="text-end">Rörelseres.</th>
                            <th class="text-end">Årets res.</th>
                            <th class="text-end">Soliditet</th>
                            <th class="text-end">Anst.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($company->financials as $fin)
                        <tr>
                            <td class="fw-semibold">{{ $fin->period_start?->format('Y') }}</td>
                            <td class="text-end">{{ $fin->formatted_revenue }}</td>
                            <td class="text-end @if($fin->operating_profit < 0) text-danger @else text-success @endif">
                                {{ $fin->operating_profit !== null ? number_format($fin->operating_profit,0,',',' ').' kr' : '–' }}
                            </td>
                            <td class="text-end @if($fin->net_profit < 0) text-danger @else text-success @endif">
                                {{ $fin->net_profit !== null ? number_format($fin->net_profit,0,',',' ').' kr' : '–' }}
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

    {{-- ── Right column ──────────────────────────────────────────────────── --}}
    <div class="col-lg-4">

        {{-- Logo --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Logotyp</div>
            <div class="card-body text-center">
                @if($company->logo_path)
                <img src="{{ asset('storage/'.$company->logo_path) }}"
                     alt="Logotyp" class="img-fluid rounded" style="max-height:120px;">
                <div class="small text-muted mt-2">{{ $company->logo_path }}</div>
                @else
                <div class="text-muted py-3"><i class="bi bi-image fs-3 d-block mb-1"></i>Ingen logotyp</div>
                @endif
            </div>
            <div class="card-footer bg-white">
                <a href="{{ route('admin.companies.edit', $company) }}#logo" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-upload me-1"></i>{{ $company->logo_path ? 'Byt logotyp' : 'Ladda upp logotyp' }}
                </a>
            </div>
        </div>

        {{-- Gallery images --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                Galleri
                <span class="badge bg-secondary ms-1">{{ $company->images->where('type','gallery')->count() }}</span>
            </div>
            <div class="card-body">
                @if($company->images->where('type','gallery')->count())
                <div class="row g-2">
                    @foreach($company->images->where('type','gallery') as $img)
                    <div class="col-4 position-relative">
                        <img src="{{ $img->url }}" alt="{{ $img->alt_text }}"
                             class="img-fluid rounded" style="height:70px;width:100%;object-fit:cover;">
                        <form method="POST"
                              action="{{ route('admin.companies.images.destroy', [$company, $img]) }}"
                              onsubmit="return confirm('Ta bort bilden?')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 lh-1"
                                    style="width:18px;height:18px;font-size:.6rem;">
                                <i class="bi bi-x"></i>
                            </button>
                        </form>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="text-muted small text-center py-2">Inga galleribilder.</div>
                @endif
            </div>
            <div class="card-footer bg-white">
                <a href="{{ route('admin.companies.edit', $company) }}#gallery" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-plus-lg me-1"></i>Lägg till bilder
                </a>
            </div>
        </div>

    </div>
</div>
@endsection
