@extends('layouts.admin')

@section('title', 'Dashboard')

@push('styles')
<style>
    .stat-card { transition: transform .15s; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-icon { width: 52px; height: 52px; border-radius: .75rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .progress { height: 6px; border-radius: 3px; }
    .bar-row { display: flex; align-items: center; gap: .75rem; }
    .bar-label { min-width: 120px; font-size: .82rem; color: #4a5568; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .bar-count { min-width: 40px; text-align: right; font-size: .82rem; font-weight: 600; color: #2d3748; }
    .month-bar-wrap { display: flex; flex-direction: column; align-items: center; gap: .25rem; flex: 1; }
    .month-bar { width: 100%; border-radius: 4px 4px 0 0; background: #3b82f6; min-height: 4px; transition: height .4s; }
    .month-label { font-size: .7rem; color: #8a94a6; }
    .month-count { font-size: .72rem; font-weight: 600; color: #2d3748; }
</style>
@endpush

@section('content')

{{-- ── Stat cards ──────────────────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">

    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-primary bg-opacity-10">
                    <i class="bi bi-buildings fs-5 text-primary"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold lh-1">{{ number_format($totalCompanies) }}</div>
                    <div class="small text-muted mt-1">Total Companies</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-success bg-opacity-10">
                    <i class="bi bi-check-circle fs-5 text-success"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold lh-1">{{ number_format($activeCompanies) }}</div>
                    <div class="small text-muted mt-1">Active</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-secondary bg-opacity-10">
                    <i class="bi bi-archive fs-5 text-secondary"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold lh-1">{{ number_format($archivedCompanies) }}</div>
                    <div class="small text-muted mt-1">Archived</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-info bg-opacity-10">
                    <i class="bi bi-graph-up fs-5 text-info"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold lh-1">{{ number_format($totalFinancials) }}</div>
                    <div class="small text-muted mt-1">Financials</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-warning bg-opacity-10">
                    <i class="bi bi-upload fs-5 text-warning"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold lh-1">{{ number_format($totalImports) }}</div>
                    <div class="small text-muted mt-1">Imports</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="stat-icon bg-danger bg-opacity-10">
                    <i class="bi bi-file-text fs-5 text-danger"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold lh-1">{{ number_format($totalPages) }}</div>
                    <div class="small text-muted mt-1">Pages</div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- ── Middle row: Chart + Top Counties + Top Cities ───────────────────────── --}}
<div class="row g-3 mb-4">

    {{-- Companies added per month (bar chart) --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <span class="fw-semibold"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Companies Added (Last 6 Months)</span>
            </div>
            <div class="card-body pt-3">
                @if($companiesByMonth->isEmpty())
                    <div class="text-muted small">No data yet.</div>
                @else
                @php $maxVal = $companiesByMonth->max() ?: 1; @endphp
                <div class="d-flex align-items-end gap-2" style="height:120px;">
                    @foreach($companiesByMonth as $month => $count)
                    <div class="month-bar-wrap">
                        <div class="month-count">{{ number_format($count) }}</div>
                        <div class="month-bar" style="height:{{ max(4, round(($count / $maxVal) * 80)) }}px;"></div>
                        <div class="month-label">{{ $month }}</div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Top Counties --}}
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <span class="fw-semibold"><i class="bi bi-geo-alt me-2 text-success"></i>Top Counties</span>
            </div>
            <div class="card-body pt-3 d-flex flex-column gap-2">
                @forelse($topCounties as $county => $count)
                @php $pct = $topCounties->max() ? round(($count / $topCounties->max()) * 100) : 0; @endphp
                <div class="bar-row">
                    <div class="bar-label">{{ $county }}</div>
                    <div class="flex-grow-1">
                        <div class="progress">
                            <div class="progress-bar bg-success" style="width:{{ $pct }}%"></div>
                        </div>
                    </div>
                    <div class="bar-count">{{ number_format($count) }}</div>
                </div>
                @empty
                <div class="text-muted small">No data yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Top Cities --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pb-0">
                <span class="fw-semibold"><i class="bi bi-building me-2 text-info"></i>Top Cities</span>
            </div>
            <div class="card-body pt-3 d-flex flex-column gap-2">
                @forelse($topCities as $city => $count)
                @php $pct = $topCities->max() ? round(($count / $topCities->max()) * 100) : 0; @endphp
                <div class="bar-row">
                    <div class="bar-label">{{ $city }}</div>
                    <div class="flex-grow-1">
                        <div class="progress">
                            <div class="progress-bar bg-info" style="width:{{ $pct }}%"></div>
                        </div>
                    </div>
                    <div class="bar-count">{{ number_format($count) }}</div>
                </div>
                @empty
                <div class="text-muted small">No data yet.</div>
                @endforelse
            </div>
        </div>
    </div>

</div>

{{-- ── Bottom row: Recent Companies + Import Summary ────────────────────────── --}}
<div class="row g-3">

    {{-- Recently added companies --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clock-history me-2 text-primary"></i>Recently Added Companies</span>
                <a href="{{ route('admin.companies.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentCompanies as $co)
                <div class="list-group-item d-flex align-items-center gap-3 py-2 px-3">
                    <div class="rounded bg-light d-flex align-items-center justify-content-center flex-shrink-0 text-muted"
                         style="width:34px;height:34px;font-size:1rem;">
                        <i class="bi bi-building"></i>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-medium text-truncate small">{{ $co->company_name }}</div>
                        <div class="text-muted" style="font-size:.75rem;">
                            {{ $co->organization_number }}
                            @if($co->city) &middot; {{ $co->city }} @endif
                            <span class="ms-1 text-muted">· {{ $co->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                    @php $sc = $co->status === 'active' ? 'success' : 'secondary'; @endphp
                    <span class="badge bg-{{ $sc }} bg-opacity-10 text-{{ $sc }} border border-{{ $sc }}">{{ ucfirst($co->status) }}</span>
                    <a href="{{ route('admin.companies.show', $co) }}" class="btn btn-sm btn-outline-primary flex-shrink-0">
                        <i class="bi bi-eye"></i>
                    </a>
                </div>
                @empty
                <div class="list-group-item text-muted small py-3">No companies yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Import summary --}}
    <div class="col-lg-5">

        {{-- Import status breakdown --}}
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white border-0 pb-0">
                <span class="fw-semibold"><i class="bi bi-pie-chart me-2 text-warning"></i>Import Status</span>
            </div>
            <div class="card-body pt-3 d-flex gap-3 justify-content-around text-center">
                <div>
                    <div class="fs-3 fw-bold text-success">{{ $importStats['completed'] }}</div>
                    <div class="small text-muted">Completed</div>
                </div>
                <div class="border-start"></div>
                <div>
                    <div class="fs-3 fw-bold text-warning">{{ $importStats['processing'] }}</div>
                    <div class="small text-muted">Pending</div>
                </div>
                <div class="border-start"></div>
                <div>
                    <div class="fs-3 fw-bold text-danger">{{ $importStats['failed'] }}</div>
                    <div class="small text-muted">Failed</div>
                </div>
            </div>
        </div>

        {{-- Recent imports table --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-arrow-repeat me-2 text-primary"></i>Recent Imports</span>
                <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            @if($recentImports->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>File</th>
                            <th class="text-end">Success</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentImports as $import)
                        @php $colours = ['completed'=>'success','failed'=>'danger','processing'=>'warning','pending'=>'secondary'] @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.imports.show', $import) }}" class="text-decoration-none text-dark">
                                    <div class="text-truncate fw-medium" style="max-width:160px">{{ $import->original_filename ?? basename($import->file_path) }}</div>
                                </a>
                                <div class="text-muted" style="font-size:.72rem;">{{ $import->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="text-end fw-semibold">{{ number_format($import->success_rows) }}</td>
                            <td>
                                <span class="badge bg-{{ $colours[$import->status] ?? 'secondary' }}">
                                    {{ ucfirst($import->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="card-body text-muted small">No imports yet.</div>
            @endif
        </div>

    </div>

</div>

@endsection

