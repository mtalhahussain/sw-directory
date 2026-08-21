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
