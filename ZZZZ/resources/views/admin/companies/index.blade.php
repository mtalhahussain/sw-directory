@extends('layouts.admin')

@section('title', __('admin.companies_title'))

@section('content')
<div class="card border-0 shadow-sm">

    {{-- Toolbar --}}
    <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-buildings me-2 text-primary"></i>{{ __('admin.companies_title') }}</span>
        <a href="{{ route('admin.companies.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i>{{ __('admin.new_company') }}
        </a>
    </div>

    {{-- Tab filters --}}
    <div class="card-body border-bottom py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            {{-- Tabs --}}
            <div class="d-flex gap-1 flex-wrap">
                @php $f = request('filter',''); @endphp
                <a href="{{ route('admin.companies.index', array_merge(request()->except('filter','page'), [])) }}"
                   class="btn btn-sm {{ $f==='' ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ __('admin.filter_all') }}
                    <span class="badge bg-white text-dark ms-1">{{ $counts['all'] }}</span>
                </a>
                <a href="{{ route('admin.companies.index', array_merge(request()->except('filter','page'), ['filter'=>'active'])) }}"
                   class="btn btn-sm {{ $f==='active' ? 'btn-success' : 'btn-outline-secondary' }}">
                    <i class="bi bi-check-circle me-1"></i>{{ __('admin.filter_active') }}
                    <span class="badge bg-white text-dark ms-1">{{ $counts['active'] }}</span>
                </a>
                <a href="{{ route('admin.companies.index', array_merge(request()->except('filter','page'), ['filter'=>'inactive'])) }}"
                   class="btn btn-sm {{ $f==='inactive' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                    <i class="bi bi-dash-circle me-1"></i>{{ __('admin.filter_inactive') }}
                    <span class="badge bg-white text-dark ms-1">{{ $counts['inactive'] }}</span>
                </a>
                <a href="{{ route('admin.companies.index', array_merge(request()->except('filter','page'), ['filter'=>'trashed'])) }}"
                   class="btn btn-sm {{ $f==='trashed' ? 'btn-danger' : 'btn-outline-danger' }}">
                    <i class="bi bi-archive me-1"></i>{{ __('admin.filter_archived') }}
                    @if($counts['trashed'] > 0)
                    <span class="badge bg-white text-danger ms-1">{{ $counts['trashed'] }}</span>
                    @endif
                </a>
            </div>
            {{-- Search + flag filters --}}
            <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
                @if(request('filter'))<input type="hidden" name="filter" value="{{ request('filter') }}">@endif
                <input type="text" name="q" class="form-control form-control-sm" style="width:220px"
                       placeholder="{{ __('admin.search_placeholder') }}" value="{{ request('q') }}">

                <div class="d-flex gap-2 border-start ps-2">
                    <div class="form-check form-check-inline m-0">
                        <input class="form-check-input" type="checkbox" name="premium" value="1" id="flt-premium"
                               {{ request('premium') ? 'checked' : '' }} onchange="this.form.submit()">
                        <label class="form-check-label small" for="flt-premium">{{ __('admin.filter_premium') }}</label>
                    </div>
                    <div class="form-check form-check-inline m-0">
                        <input class="form-check-input" type="checkbox" name="badge" value="1" id="flt-badge"
                               {{ request('badge') ? 'checked' : '' }} onchange="this.form.submit()">
                        <label class="form-check-label small" for="flt-badge">{{ __('admin.filter_badge') }}</label>
                    </div>
                    <div class="form-check form-check-inline m-0">
                        <input class="form-check-input" type="checkbox" name="featured" value="1" id="flt-featured"
                               {{ request('featured') ? 'checked' : '' }} onchange="this.form.submit()">
                        <label class="form-check-label small" for="flt-featured">{{ __('admin.filter_highlighted') }}</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-search"></i>
                </button>
                @if(request()->hasAny(['q','filter','premium','badge','featured']))
                <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('admin.btn_clear') }}</a>
                @endif
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.col_company') }}</th>
                    <th>{{ __('admin.col_orgnr') }}</th>
                    <th>{{ __('admin.col_city') }}</th>
                    <th class="text-center">{{ __('admin.col_images') }}</th>
                    <th class="text-center">{{ __('admin.col_status') }}</th>
                    <th class="text-center">{{ __('admin.col_premium') }}</th>
                    <th class="text-center">{{ __('admin.col_badge') }}</th>
                    <th class="text-center">{{ __('admin.col_highlighted') }}</th>
                    <th class="text-center">{{ __('admin.col_priority') }}</th>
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
                            {{ $company->trashed() ? __('admin.status_archived') : $company->status }}
                        </span>
                    </td>

                    {{-- Toggle: is_premium --}}
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}" class="ajax-toggle-form">
                            @csrf @method('PATCH')
                            <input type="hidden" name="field" value="is_premium">
                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"
                                    title="{{ $company->is_premium ? __('admin.toggle_premium_on') : __('admin.toggle_premium_off') }}"
                                    data-title-on="{{ __('admin.toggle_premium_on') }}" data-title-off="{{ __('admin.toggle_premium_off') }}">
                                <i class="bi bi-star{{ $company->is_premium ? '-fill text-warning' : ' text-muted' }} fs-5"></i>
                            </button>
                        </form>
                    </td>

                    {{-- Toggle: premium_badge --}}
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}" class="ajax-toggle-form">
                            @csrf @method('PATCH')
                            <input type="hidden" name="field" value="premium_badge">
                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"
                                    title="{{ $company->premium_badge ? __('admin.toggle_badge_on') : __('admin.toggle_badge_off') }}"
                                    data-title-on="{{ __('admin.toggle_badge_on') }}" data-title-off="{{ __('admin.toggle_badge_off') }}">
                                <i class="bi bi-award{{ $company->premium_badge ? '-fill text-warning' : ' text-muted' }} fs-5"></i>
                            </button>
                        </form>
                    </td>

                    {{-- Toggle: is_highlighted --}}
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.companies.toggle', $company) }}" class="ajax-toggle-form">
                            @csrf @method('PATCH')
                            <input type="hidden" name="field" value="is_highlighted">
                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"
                                    title="{{ $company->is_highlighted ? __('admin.toggle_highlighted_on') : __('admin.toggle_highlighted_off') }}"
                                    data-title-on="{{ __('admin.toggle_highlighted_on') }}" data-title-off="{{ __('admin.toggle_highlighted_off') }}">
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
                                  data-confirm="{{ __('admin.confirm_archive') }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="{{ __('admin.btn_archive') }}">
                                    <i class="bi bi-archive"></i>
                                </button>
                            </form>
                            @else
                            <form method="POST" action="{{ route('admin.companies.restore', $company->id) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-success" title="{{ __('admin.btn_restore') }}">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.companies.force-delete', $company->id) }}"
                                  data-confirm="{{ __('admin.confirm_perm_delete') }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger" title="{{ __('admin.confirm_perm_delete') }}">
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
                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>{{ __('admin.no_companies') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small">
            {{ __('admin.pagination_showing', ['first' => $companies->firstItem(), 'last' => $companies->lastItem(), 'total' => $companies->total()]) }}
        </span>
        {{ $companies->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.classList.contains('ajax-toggle-form')) return;
    e.preventDefault();

    var ICONS = {
        is_premium:     { base: 'star',      color: 'warning' },
        premium_badge:  { base: 'award',     color: 'warning' },
        is_highlighted: { base: 'lightning', color: 'primary' },
    };

    var btn   = form.querySelector('button');
    var icon  = form.querySelector('i');
    var field = form.querySelector('input[name="field"]').value;
    var cfg   = ICONS[field];

    btn.disabled = true;

    fetch(form.action, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-HTTP-Method-Override': 'PATCH',
            'Accept': 'application/json',
        },
        body: new FormData(form),
    })
        .then(function (res) { if (!res.ok) throw new Error('toggle failed'); return res.json(); })
        .then(function (data) {
            var on = !!data.value;
            icon.classList.remove('bi-' + cfg.base, 'bi-' + cfg.base + '-fill', 'text-warning', 'text-primary', 'text-muted');
            icon.classList.add(on ? 'bi-' + cfg.base + '-fill' : 'bi-' + cfg.base, on ? 'text-' + cfg.color : 'text-muted');
            // data-title-* holds the NEXT action (tooltip text) — the toast should
            // confirm what just happened, which is the opposite label.
            var doneMsg = on ? btn.dataset.titleOff : btn.dataset.titleOn;
            btn.title = on ? btn.dataset.titleOn : btn.dataset.titleOff;

            Swal.fire({
                toast: true, position: 'top-end', icon: 'success', showConfirmButton: false, timer: 1800,
                text: doneMsg,
            });
        })
        .catch(function () {
            Swal.fire({
                toast: true, position: 'top-end', icon: 'error', showConfirmButton: false, timer: 2500,
                text: '{{ __('admin.toggle_failed') }}',
            });
        })
        .finally(function () { btn.disabled = false; });
});
</script>
@endpush
