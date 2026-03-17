@extends('layouts.admin')

@section('title', 'Company Imports')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-semibold">Company Imports</h5>
    <a href="{{ route('admin.imports.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-upload me-1"></i>Upload New File
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-arrow-repeat me-2 text-primary"></i>Import History
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>File</th>
                    <th>Status</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Processed</th>
                    <th class="text-end">Success</th>
                    <th class="text-end">Failed</th>
                    <th>Uploaded</th>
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
                        No imports yet. <a href="{{ route('admin.imports.create') }}">Upload a file</a> to get started.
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
