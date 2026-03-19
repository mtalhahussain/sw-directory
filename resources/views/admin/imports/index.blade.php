@extends('layouts.admin')

@section('title', __('admin.imports_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-semibold">{{ __('admin.imports_title') }}</h5>
    <a href="{{ route('admin.imports.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-upload me-1"></i>{{ __('admin.imports_upload_new') }}
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-arrow-repeat me-2 text-primary"></i>{{ __('admin.imports_history') }}
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.import_col_id') }}</th>
                    <th>{{ __('admin.import_col_file') }}</th>
                    <th>{{ __('admin.import_col_status') }}</th>
                    <th class="text-end">{{ __('admin.import_col_total') }}</th>
                    <th class="text-end">{{ __('admin.import_col_processed') }}</th>
                    <th class="text-end">{{ __('admin.import_col_success') }}</th>
                    <th class="text-end">{{ __('admin.import_col_failed') }}</th>
                    <th>{{ __('admin.import_col_uploaded') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($imports as $import)
                @php
                    $colours = ['completed' => 'success', 'failed' => 'danger', 'processing' => 'warning', 'pending' => 'secondary'];
                @endphp
                <tr>
                    <td class="text-muted small">{{ $import->id }}</td>
                    <td class="small text-truncate" style="max-width:200px">{{ $import->original_filename ?? basename($import->file_path) }}</td>
                    <td>
                        <span class="badge bg-{{ $colours[$import->status] ?? 'secondary' }}">
                            {{ ucfirst($import->status) }}
                        </span>
                    </td>
                    <td class="text-end">{{ number_format($import->total_rows) }}</td>
                    <td class="text-end">{{ number_format($import->processed_rows) }}</td>
                    <td class="text-end text-success fw-semibold">{{ number_format($import->success_rows) }}</td>
                    <td class="text-end @if($import->failed_rows) text-danger fw-semibold @endif">{{ $import->failed_rows }}</td>
                    <td class="small text-muted">{{ $import->created_at->format('Y-m-d H:i') }}</td>
                    <td>
                        <a href="{{ route('admin.imports.show', $import) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center text-muted py-5">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        {{ __('admin.imports_empty') }} <a href="{{ route('admin.imports.create') }}">{{ __('admin.imports_upload_new') }}</a> {{ __('admin.imports_upload_cta') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($imports->hasPages())
    <div class="card-footer bg-white">
        {{ $imports->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
