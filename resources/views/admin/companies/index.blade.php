@extends('layouts.admin')

@section('title', 'Företag')

@section('content')
<div class="card border-0 shadow-sm">

    {{-- Toolbar --}}
    <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-buildings me-2 text-primary"></i>Företag</span>
        <a href="{{ route('admin.companies.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Nytt företag
        </a>
    </div>

    {{-- Filters --}}
    <div class="card-body border-bottom py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Sök namn, org.nr, ort…" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <select name="filter" class="form-select form-select-sm">
                    <option value="">Alla</option>
                    <option value="premium"     @selected(request('filter')==='premium')>Premium</option>
                    <option value="highlighted" @selected(request('filter')==='highlighted')>Utvalda</option>
                    <option value="trashed"     @selected(request('filter')==='trashed')>Arkiverade</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-search me-1"></i>Filtrera
                </button>
                @if(request()->hasAny(['q','filter']))
                <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Rensa</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Företag</th>
                    <th>Org.nr</th>
                    <th>Ort</th>
                    <th class="text-center">Bilder</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Premium</th>
                    <th class="text-center">Badge</th>
                    <th class="text-center">Utvald</th>
                    <th class="text-center">Prio</th>
                    <th style="width:130px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($companies as $company)
                <tr class="{{ $company->trashed() ? 'table-secondary opacity-75' : '' }}">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if($company->logo_path)
                            <img src="{{ asset('storage/'.$company->logo_path) }}" class="rounded flex-shrink-0"
                                 style="width:28px;height:28px;object-fit:contain;" alt="">
                            @else
                            <div class="rounded bg-light d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width:28px;height:28px;">
                                <i class="bi bi-building text-muted" style="font-size:.7rem;"></i>
                            </div>
                            @endif
                            <span class="fw-medium text-truncate" style="max-width:180px">{{ $company->company_name }}</span>
                        </div>
                    </td>
                    <td class="text-muted">{{ $company->organization_number }}</td>
                    <td>{{ $company->city ?? '–' }}</td>
                    <td class="text-center text-muted">{{ $company->images_count }}</td>
                    <td class="text-center">
                        <span class="badge @if($company->trashed()) bg-danger @elseif($company->status==='active') bg-success @else bg-secondary @endif">
                            {{ $company->trashed() ? 'arkiverad' : $company->status }}
                        </span>
                    </td>

                    {{-- Toggle: is_premium --}}
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="field" value="is_premium">
                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"
                                    title="{{ $company->is_premium ? 'Avaktivera premium' : 'Aktivera premium' }}">
                                <i class="bi bi-star{{ $company->is_premium ? '-fill text-warning' : ' text-muted' }} fs-5"></i>
                            </button>
                        </form>
                    </td>

                    {{-- Toggle: premium_badge --}}
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="field" value="premium_badge">
                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"
                                    title="{{ $company->premium_badge ? 'Ta bort badge' : 'Lägg till badge' }}">
                                <i class="bi bi-award{{ $company->premium_badge ? '-fill text-warning' : ' text-muted' }} fs-5"></i>
                            </button>
                        </form>
                    </td>

                    {{-- Toggle: is_highlighted --}}
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="field" value="is_highlighted">
                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"
                                    title="{{ $company->is_highlighted ? 'Ta bort utvald' : 'Markera som utvald' }}">
                                <i class="bi bi-lightning{{ $company->is_highlighted ? '-fill text-primary' : ' text-muted' }} fs-5"></i>
                            </button>
                        </form>
                    </td>

                    <td class="text-center fw-semibold">{{ $company->priority_order }}</td>

                    <td>
                        <div class="d-flex gap-1 justify-content-end">
                            <a href="{{ route('admin.companies.show', $company) }}"
                               class="btn btn-sm btn-outline-primary" title="Visa">
                                <i class="bi bi-eye"></i>
                            </a>
                            @if(!$company->trashed())
                            <a href="{{ route('admin.companies.edit', $company) }}"
                               class="btn btn-sm btn-outline-secondary" title="Redigera">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.companies.destroy', $company) }}"
                                  onsubmit="return confirm('Arkivera företaget?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Arkivera">
                                    <i class="bi bi-archive"></i>
                                </button>
                            </form>
                            @else
                            <form method="POST" action="{{ route('admin.companies.restore', $company->id) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-success" title="Återställ">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.companies.force-delete', $company->id) }}"
                                  onsubmit="return confirm('PERMANENT radering – kan ej ångras!')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger" title="Radera permanent">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>Inga företag hittades.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small">
            Visar {{ $companies->firstItem() }}–{{ $companies->lastItem() }}
            av {{ $companies->total() }} resultat
        </span>
        {{ $companies->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
