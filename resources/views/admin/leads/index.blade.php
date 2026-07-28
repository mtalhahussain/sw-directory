@extends('layouts.admin')

@section('title', __('admin.leads_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0">{{ __('admin.leads_title') }}</h5>
</div>

<div class="card border-0 shadow-sm">
    @if($leads->count())
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.leads_col_company') }}</th>
                    <th>{{ __('admin.leads_col_name') }}</th>
                    <th>{{ __('admin.leads_col_contact') }}</th>
                    <th>{{ __('admin.leads_col_message') }}</th>
                    <th>{{ __('admin.leads_col_date') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($leads as $lead)
                <tr>
                    <td>{{ $lead->company->company_name }}</td>
                    <td>{{ $lead->name }}</td>
                    <td>{{ $lead->contact }}</td>
                    <td class="text-truncate" style="max-width:300px;">{{ $lead->message }}</td>
                    <td class="small text-muted">{{ $lead->created_at->format('Y-m-d') }}</td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" class="d-inline"
                              data-confirm="{{ __('admin.leads_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $leads->links() }}</div>
    @else
    <div class="card-body text-muted text-center py-5">
        <i class="bi bi-inbox fs-3 d-block mb-2 opacity-25"></i>
        {{ __('admin.leads_empty') }}
    </div>
    @endif
</div>
@endsection
