{{-- Income Statement --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-calendar3 me-2 text-primary"></i>{{ __('admin.fin_period') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_period_start') }} <span class="text-danger">*</span></label>
                <input type="date" name="period_start" class="form-control @error('period_start') is-invalid @enderror"
                       value="{{ old('period_start', $financial->period_start?->format('Y-m-d') ?? '') }}" required>
                @error('period_start')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_period_end') }}</label>
                <input type="date" name="period_end" class="form-control @error('period_end') is-invalid @enderror"
                       value="{{ old('period_end', $financial->period_end?->format('Y-m-d') ?? '') }}">
                @error('period_end')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_reported_date') }}</label>
                <input type="date" name="reported_date" class="form-control"
                       value="{{ old('reported_date', $financial->reported_date?->format('Y-m-d') ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_data_source') }}</label>
                <input type="text" name="data_source" class="form-control" maxlength="100"
                       value="{{ old('data_source', $financial->data_source ?? '') }}">
            </div>
        </div>
    </div>
</div>

{{-- Income Statement --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-graph-up me-2 text-primary"></i>{{ __('admin.fin_income_statement') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_net_revenue') }}</label>
                <div class="input-group">
                    <input type="number" name="net_revenue" class="form-control"
                           value="{{ old('net_revenue', $financial->net_revenue ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_gross_profit') }}</label>
                <div class="input-group">
                    <input type="number" name="gross_profit" class="form-control"
                           value="{{ old('gross_profit', $financial->gross_profit ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_operating_profit') }}</label>
                <div class="input-group">
                    <input type="number" name="operating_profit" class="form-control"
                           value="{{ old('operating_profit', $financial->operating_profit ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_profit_before_tax') }}</label>
                <div class="input-group">
                    <input type="number" name="profit_before_tax" class="form-control"
                           value="{{ old('profit_before_tax', $financial->profit_before_tax ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_net_profit') }}</label>
                <div class="input-group">
                    <input type="number" name="net_profit" class="form-control"
                           value="{{ old('net_profit', $financial->net_profit ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_employees') }}</label>
                <input type="number" name="number_of_employees" class="form-control" min="0"
                       value="{{ old('number_of_employees', $financial->number_of_employees ?? '') }}">
            </div>
        </div>
    </div>
</div>

{{-- Balance Sheet --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-bank me-2 text-primary"></i>{{ __('admin.fin_balance_sheet') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_total_assets') }}</label>
                <div class="input-group">
                    <input type="number" name="total_assets" class="form-control"
                           value="{{ old('total_assets', $financial->total_assets ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_total_equity') }}</label>
                <div class="input-group">
                    <input type="number" name="total_equity" class="form-control"
                           value="{{ old('total_equity', $financial->total_equity ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_total_liabilities') }}</label>
                <div class="input-group">
                    <input type="number" name="total_liabilities" class="form-control"
                           value="{{ old('total_liabilities', $financial->total_liabilities ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('admin.fin_current_assets') }}</label>
                <div class="input-group">
                    <input type="number" name="current_assets" class="form-control"
                           value="{{ old('current_assets', $financial->current_assets ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('admin.fin_non_current_assets') }}</label>
                <div class="input-group">
                    <input type="number" name="non_current_assets" class="form-control"
                           value="{{ old('non_current_assets', $financial->non_current_assets ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('admin.fin_current_liabilities') }}</label>
                <div class="input-group">
                    <input type="number" name="current_liabilities" class="form-control"
                           value="{{ old('current_liabilities', $financial->current_liabilities ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('admin.fin_non_current_liabilities') }}</label>
                <div class="input-group">
                    <input type="number" name="non_current_liabilities" class="form-control"
                           value="{{ old('non_current_liabilities', $financial->non_current_liabilities ?? '') }}">
                    <span class="input-group-text">kr</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Ratios --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-percent me-2 text-primary"></i>{{ __('admin.fin_ratios') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_return_on_equity') }}</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="return_on_equity" class="form-control"
                           value="{{ old('return_on_equity', $financial->return_on_equity ?? '') }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_profit_margin') }}</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="profit_margin" class="form-control"
                           value="{{ old('profit_margin', $financial->profit_margin ?? '') }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('admin.fin_equity_ratio') }}</label>
                <div class="input-group">
                    <input type="number" step="0.01" name="equity_ratio" class="form-control"
                           value="{{ old('equity_ratio', $financial->equity_ratio ?? '') }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
        </div>
    </div>
</div>
