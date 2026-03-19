@extends('layouts.admin')

@section('title', 'Import #' . $import->id)

@section('content')
@php
    $colours = ['completed' => 'success', 'failed' => 'danger', 'processing' => 'warning', 'pending' => 'secondary'];
    $colour  = $colours[$import->status] ?? 'secondary';
@endphp

<div class="d-flex align-items-center mb-3 gap-2">
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-semibold">Import #{{ $import->id }}</h5>
    <span id="status-badge" class="badge bg-{{ $colour }} ms-1">{{ ucfirst($import->status) }}</span>

    @if(in_array($import->status, ['pending', 'failed', 'processing']))
    <div class="ms-auto d-flex gap-2 align-items-center">
        @if($import->status === 'processing')
        <span class="small text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Stuck? Force restart:</span>
        @endif
        {{-- Re-queue (via queue worker / database queue) --}}
        <form action="{{ route('admin.imports.retry', $import) }}" method="POST"
              data-confirm="{{ __('admin.import_show_confirm_retry') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-warning">
                <i class="bi bi-arrow-clockwise me-1"></i>{{ __('admin.import_show_retry') }}
            </button>
        </form>
        {{-- Run Now: spawns artisan import:process in background — no queue worker needed --}}
        <button type="button" class="btn btn-sm btn-primary" id="runNowBtn"
                data-url="{{ route('admin.imports.process-now', $import) }}">
            <i class="bi bi-play-fill me-1"></i>{{ __('admin.import_run_now') }}
        </button>
    </div>
    @endif
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 small mb-3">
        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show py-2 small mb-3">
        <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row g-3 mb-4">
    {{-- Stats cards --}}
    <div class="col-6 col-lg">
        <div class="card border-0 shadow-sm text-center py-3">
            <div id="stat-total" class="fs-2 fw-bold">{{ number_format($import->total_rows) }}</div>
            <div class="small text-muted">{{ __('admin.import_show_total_rows') }}</div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card border-0 shadow-sm text-center py-3">
            <div id="stat-success" class="fs-2 fw-bold text-success">{{ number_format($import->success_rows) }}</div>
            <div class="small text-muted">{{ __('admin.import_show_success') }}</div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card border-0 shadow-sm text-center py-3">
            <div id="stat-duplicates" class="fs-2 fw-bold text-warning">{{ number_format($import->duplicate_rows) }}</div>
            <div class="small text-muted">{{ __('admin.import_show_duplicates') }}</div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card border-0 shadow-sm text-center py-3">
            <div id="stat-failed" class="fs-2 fw-bold {{ $import->failed_rows ? 'text-danger' : 'text-muted' }}">{{ number_format($import->failed_rows) }}</div>
            <div class="small text-muted">{{ __('admin.import_show_failed') }}</div>
        </div>
    </div>
</div>

{{-- Progress bar (visible when processing) --}}
<div id="progress-wrap" class="card border-0 shadow-sm mb-4{{ in_array($import->status, ['pending','processing']) ? '' : ' d-none' }}">
    <div class="card-body">
        <div class="d-flex justify-content-between small mb-1">
            <span>{{ __('admin.import_show_progress') }}</span>
            <span id="progress-pct">{{ $import->progress_percentage }}%</span>
        </div>
        <div class="progress" style="height:12px">
            <div id="progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-warning"
                 style="width: {{ $import->progress_percentage }}%"></div>
        </div>
    </div>
</div>

{{-- Details --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">{{ __('admin.import_show_details') }}</div>
    <div class="card-body">
        <table class="table table-sm mb-0">
            <tr>
                <th class="text-muted" style="width:180px">{{ __('admin.import_show_file') }}</th>
                <td>{{ $import->original_filename ?? basename($import->file_path) }}</td>
            </tr>
            <tr>
                <th class="text-muted">{{ __('admin.import_show_file_path') }}</th>
                <td class="small text-muted">{{ $import->file_path }}</td>
            </tr>
            <tr>
                <th class="text-muted">{{ __('admin.import_show_uploaded') }}</th>
                <td>{{ $import->created_at->format('Y-m-d H:i:s') }}</td>
            </tr>
            <tr>
                <th class="text-muted">{{ __('admin.import_show_started') }}</th>
                <td id="detail-started">{{ $import->started_at?->format('Y-m-d H:i:s') ?? '–' }}</td>
            </tr>
            <tr>
                <th class="text-muted">{{ __('admin.import_show_completed') }}</th>
                <td id="detail-completed">{{ $import->completed_at?->format('Y-m-d H:i:s') ?? '–' }}</td>
            </tr>
            <tr>
                <th class="text-muted">{{ __('admin.import_show_duration') }}</th>
                <td id="detail-duration">{{ $import->duration ?? '–' }}</td>
            </tr>
            <tr id="error-row" class="{{ $import->error_message ? '' : 'd-none' }}">
                <th class="text-muted">{{ __('admin.import_show_error') }}</th>
                <td id="detail-error" class="text-danger">{{ $import->error_message }}</td>
            </tr>
        </table>
    </div>
</div>

{{-- AJAX live polling --}}
@push('scripts')
<script>
(function () {
    const statusUrl = '{{ route('admin.imports.status', $import) }}';
    const active    = {{ in_array($import->status, ['pending','processing']) ? 'true' : 'false' }};

    if (! active) return;

    const fmt = n => Number(n).toLocaleString();

    const colourMap = { completed: 'success', failed: 'danger', processing: 'warning', pending: 'secondary' };

    function poll() {
        fetch(statusUrl, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                // Cards
                document.getElementById('stat-total').textContent      = fmt(d.total_rows);
                document.getElementById('stat-success').textContent    = fmt(d.success_rows);
                document.getElementById('stat-duplicates').textContent = fmt(d.duplicate_rows);

                const failEl = document.getElementById('stat-failed');
                failEl.textContent = fmt(d.failed_rows);
                failEl.className   = 'fs-2 fw-bold ' + (d.failed_rows > 0 ? 'text-danger' : 'text-muted');

                // Status badge
                const badge = document.getElementById('status-badge');
                badge.textContent = d.status_label;
                badge.className   = 'badge bg-' + (colourMap[d.status] ?? 'secondary') + ' ms-1';

                // Progress bar — show whenever active, indeterminate if total not yet known
                const wrap = document.getElementById('progress-wrap');
                const bar  = document.getElementById('progress-bar');
                const pct  = document.getElementById('progress-pct');
                if (d.active) {
                    wrap.classList.remove('d-none');
                    if (d.total_rows > 0) {
                        bar.style.width          = d.progress + '%';
                        bar.style.minWidth       = '';
                        pct.textContent          = d.progress + '%';
                    } else {
                        // total_rows not yet known — show a full indeterminate bar
                        bar.style.width          = '100%';
                        bar.style.minWidth       = '100%';
                        pct.textContent          = 'Processing…';
                    }
                } else {
                    wrap.classList.add('d-none');
                }

                // Detail rows
                document.getElementById('detail-started').textContent   = d.started_at   ?? '–';
                document.getElementById('detail-completed').textContent = d.completed_at ?? '–';
                document.getElementById('detail-duration').textContent  = d.duration     ?? '–';

                const errRow = document.getElementById('error-row');
                if (d.error_message) {
                    document.getElementById('detail-error').textContent = d.error_message;
                    errRow.classList.remove('d-none');
                } else {
                    errRow.classList.add('d-none');
                }

                // Keep polling only while active
                if (d.active) {
                    setTimeout(poll, 3000);
                }
            })
            .catch(() => setTimeout(poll, 5000)); // retry on network error
    }

    setTimeout(poll, 3000);
})();

// ── "Run Now" button ─────────────────────────────────────────────────────────
const runNowBtn = document.getElementById('runNowBtn');
if (runNowBtn) {
    runNowBtn.addEventListener('click', function () {
        runNowBtn.disabled = true;
        runNowBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Starting…';

        fetch(runNowBtn.dataset.url, {
            method:  'POST',
            headers: {
                'X-CSRF-TOKEN':  document.querySelector('meta[name=csrf-token]')?.content
                              || '{{ csrf_token() }}',
                'Accept':        'application/json',
                'Content-Type':  'application/json',
            },
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                runNowBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i>{{ __("admin.import_run_started") }}';
            } else {
                runNowBtn.disabled  = false;
                runNowBtn.innerHTML = '<i class="bi bi-play-fill me-1"></i>{{ __("admin.import_run_now") }}';
                alert(data.message || 'Error starting import.');
            }
        })
        .catch(() => {
            runNowBtn.disabled  = false;
            runNowBtn.innerHTML = '<i class="bi bi-play-fill me-1"></i>{{ __("admin.import_run_now") }}';
        });
    });
}
</script>
@endpush
@endsection
