@extends('layouts.admin')

@section('title', __('admin.leads_title'))

@section('content')
<div class="card border-0 shadow-sm">

    {{-- Toolbar --}}
    <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span class="fw-semibold">
            <i class="bi bi-envelope-paper me-2 text-primary"></i>{{ __('admin.leads_title') }}
            <span class="badge bg-light text-dark border ms-1">{{ $leads->total() }}</span>
        </span>
    </div>

    {{-- Search + date filter --}}
    <div class="card-body border-bottom py-2">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center justify-content-end">
            <input type="text" name="q" class="form-control form-control-sm" style="width:260px"
                   placeholder="{{ __('admin.leads_search_placeholder') }}" value="{{ request('q') }}">

            <div class="d-flex gap-2 align-items-center border-start ps-2">
                <label class="small text-muted mb-0">{{ __('admin.leads_filter_from') }}</label>
                <input type="date" name="from" class="form-control form-control-sm" style="width:150px" value="{{ request('from') }}">
                <label class="small text-muted mb-0">{{ __('admin.leads_filter_to') }}</label>
                <input type="date" name="to" class="form-control form-control-sm" style="width:150px" value="{{ request('to') }}">
            </div>

            <button type="submit" class="btn btn-sm btn-primary">
                <i class="bi bi-search"></i>
            </button>
            @if(request()->hasAny(['q','from','to']))
            <a href="{{ route('admin.leads.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('admin.btn_clear') }}</a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.leads_col_company') }}</th>
                    <th>{{ __('admin.leads_col_name') }}</th>
                    <th>{{ __('admin.leads_col_contact') }}</th>
                    <th>{{ __('admin.leads_col_message') }}</th>
                    <th>{{ __('admin.leads_col_date') }}</th>
                    <th style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($leads as $lead)
                <tr>
                    <td>
                        @if($lead->company)
                        <a href="{{ route('admin.companies.show', $lead->company) }}" class="text-decoration-none fw-medium">
                            {{ $lead->company->company_name }}
                        </a>
                        @else
                        <span class="text-muted">–</span>
                        @endif
                    </td>
                    <td>{{ $lead->name }}</td>
                    <td>{{ $lead->contact }}</td>
                    <td class="text-truncate" style="max-width:300px;" title="{{ $lead->message }}">{{ $lead->message }}</td>
                    <td class="text-muted text-nowrap">{{ $lead->created_at->format('d-M-Y h:i A') }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" class="d-inline"
                              data-confirm="{{ __('admin.leads_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                        {{ request()->hasAny(['q','from','to']) ? __('admin.leads_no_results') : __('admin.leads_empty') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($leads->total())
    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small">
            {{ __('admin.pagination_showing', ['first' => $leads->firstItem(), 'last' => $leads->lastItem(), 'total' => $leads->total()]) }}
        </span>
        {{ $leads->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
