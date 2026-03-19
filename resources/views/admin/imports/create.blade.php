@extends('layouts.admin')

@section('title', __('admin.upload_title'))

@push('styles')
<style>
    .upload-zone {
        border: 2px dashed #ced4da;
        border-radius: .75rem;
        padding: 3rem 2rem;
        text-align: center;
        cursor: pointer;
        transition: border-color .2s, background .2s;
    }
    .upload-zone:hover,
    .upload-zone.dragover {
        border-color: #0d6efd;
        background: #f0f6ff;
    }
    .upload-zone .icon { font-size: 3rem; color: #adb5bd; }
    .upload-zone.has-file .icon { color: #0d6efd; }

    /* Progress modal */
    #uploadModal .modal-content { border-radius: 1rem; overflow: hidden; }
    .progress-bar-upload {
        height: 22px;
        border-radius: 11px;
        transition: width .2s ease;
        font-size: .8rem;
        line-height: 22px;
    }
    .progress-upload {
        height: 22px;
        border-radius: 11px;
        background: #e9ecef;
    }
    #uploadStatus { font-size: .85rem; }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">

        <div class="d-flex align-items-center mb-3 gap-2">
            <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h5 class="mb-0 fw-semibold">{{ __('admin.upload_heading') }}</h5>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form id="uploadForm">
                    @csrf

                    {{-- Label wraps dropZone so native browser click works without JS --}}
                    <label for="fileInput" class="d-block" style="cursor:pointer">
                        <div class="upload-zone mb-3" id="dropZone">
                            <div class="icon mb-2"><i class="bi bi-cloud-arrow-up" id="dropIcon"></i></div>
                            <div id="dropText" class="fw-semibold text-muted">{{ __('admin.upload_drag_drop') }}</div>
                            <div class="small text-muted mt-1">{{ __('admin.upload_or_click') }}</div>
                            <div id="fileName" class="mt-2 text-primary fw-semibold small d-none"></div>
                        </div>
                    </label>
                    {{-- opacity:0 so .click() works; display:none can block it in some browsers --}}
                    <input type="file" id="fileInput" name="file" accept=".xlsx,.xls,.csv"
                           style="position:absolute;opacity:0;width:0;height:0;overflow:hidden" required>

                    <div class="form-text text-muted mb-3">
                        {{ __('admin.upload_accepted') }}
                    </div>

                    <div class="alert alert-info small mb-4">
                        <i class="bi bi-info-circle me-2"></i>
                        {!! __('admin.upload_background') !!}
                    </div>

                    <div id="chunkProgressWrap" class="d-none mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span id="chunkLabel">{{ __('admin.uploading_chunk') }}</span>
                            <span id="chunkPct">0%</span>
                        </div>
                        <div class="progress" style="height:8px;border-radius:4px;background:#e9ecef;">
                            <div id="chunkBar" class="progress-bar bg-primary" style="width:0%;border-radius:4px;transition:width .15s;"></div>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg" id="uploadBtn" disabled>
                            <i class="bi bi-upload me-2"></i>{{ __('admin.upload_btn') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

{{-- ── Upload Progress Modal ─────────────────────────────────────────────── --}}
<div class="modal fade" id="uploadModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body p-4">

                <div class="text-center mb-3">
                    <div id="modalIcon" class="mb-2" style="font-size:2.5rem">
                        <i class="bi bi-cloud-arrow-up text-primary"></i>
                    </div>
                    <h5 class="fw-semibold mb-0" id="modalTitle">{{ __('admin.upload_modal_title') }}</h5>
                    <div class="text-muted small mt-1" id="modalSubtitle">{{ __('admin.upload_modal_sub') }}</div>
                </div>

                <div class="progress-upload mb-2" style="position:relative;">
                    <div class="progress-bar-upload bg-success" id="progressBar" style="width:0%;"></div>
                    <span id="modalPct" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:600;color:#555;">0%</span>
                </div>

                <div class="d-flex justify-content-between" id="uploadStatus">
                    <span id="uploadedSize" class="text-muted">0 MB</span>
                    <span id="uploadSpeed" class="text-muted">– MB/s</span>
                    <span id="uploadTotal" class="text-muted">0 MB</span>
                </div>

                <div id="uploadDone" class="d-none mt-3">
                    <div class="alert alert-success mb-0 small">
                        <i class="bi bi-check-circle me-2"></i>
                        <span id="doneMessage"></span>
                    </div>
                </div>

                <div id="uploadError" class="d-none mt-3">
                    <div class="alert alert-danger mb-0 small">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        <span id="errorMessage"></span>
                    </div>
                    <div class="d-grid mt-2">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('admin.upload_try_again') }}</button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const CHUNK_SIZE = 2 * 1024 * 1024; // 2 MB per slice — safe for any shared hosting timeout

    const i18n = {
        uploading:    @json(__('admin.upload_modal_title')),
        pleaseWait:   @json(__('admin.upload_modal_sub')),
        complete:     @json(__('admin.upload_complete')),
        redirecting:  @json(__('admin.upload_redirecting')),
        failed:       @json(__('admin.upload_failed')),
        unexpected:   @json(__('admin.upload_unexpected')),
        networkError: @json(__('admin.upload_network_error')),
        chunkLabel:   @json(__('admin.uploading_chunk')),
    };

    const dropZone  = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const fileName  = document.getElementById('fileName');
    const dropText  = document.getElementById('dropText');
    const dropIcon  = document.getElementById('dropIcon');
    const uploadBtn = document.getElementById('uploadBtn');
    const uploadForm= document.getElementById('uploadForm');
    const chunkWrap = document.getElementById('chunkProgressWrap');
    const chunkBar  = document.getElementById('chunkBar');
    const chunkPct  = document.getElementById('chunkPct');
    const chunkLbl  = document.getElementById('chunkLabel');

    let modal = null;
    function getModal() {
        if (!modal) modal = new bootstrap.Modal(document.getElementById('uploadModal'));
        return modal;
    }

    // ── File selection ──────────────────────────────────────────────────────
    fileInput.addEventListener('change', function () {
        if (fileInput.files.length) onFileSelected(fileInput.files[0]);
    });
    dropZone.addEventListener('dragover',  e => { e.preventDefault(); dropZone.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
    dropZone.addEventListener('drop', e => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            onFileSelected(e.dataTransfer.files[0]);
        }
    });

    function onFileSelected(file) {
        dropZone.classList.add('has-file');
        dropIcon.className = 'bi bi-file-earmark-spreadsheet';
        dropText.textContent = file.name;
        fileName.textContent = formatBytes(file.size);
        fileName.classList.remove('d-none');
        uploadBtn.disabled = false;
    }

    // ── UUID v4 helper ─────────────────────────────────────────────────────
    function uuidv4() {
        return ([1e7]+-1e3+-4e3+-8e3+-1e11).replace(/[018]/g, c =>
            (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16));
    }

    // ── Chunked upload ─────────────────────────────────────────────────────
    uploadForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const file = fileInput.files[0];
        if (!file) return;

        uploadBtn.disabled = true;
        chunkWrap.classList.remove('d-none');

        const uuid        = uuidv4();
        const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
        let   chunkIndex  = 0;

        // Show modal
        resetModal();
        document.getElementById('uploadTotal').textContent = formatBytes(file.size);
        getModal().show();

        function uploadNextChunk() {
            const start  = chunkIndex * CHUNK_SIZE;
            const end    = Math.min(start + CHUNK_SIZE, file.size);
            const blob   = file.slice(start, end);

            const fd = new FormData();
            fd.append('_token',      '{{ csrf_token() }}');
            fd.append('file',        blob, file.name);
            fd.append('upload_uuid', uuid);
            fd.append('chunk',       chunkIndex);
            fd.append('chunks',      totalChunks);
            fd.append('filename',    file.name);

            // Update inline progress bar
            const overallPct = Math.round((chunkIndex / totalChunks) * 100);
            setChunkProgress(overallPct, chunkIndex + 1, totalChunks);
            setModalProgress(overallPct);
            document.getElementById('uploadedSize').textContent = formatBytes(start);

            const xhr = new XMLHttpRequest();

            xhr.upload.onprogress = function (evt) {
                if (!evt.lengthComputable) return;
                const p = Math.round(((start + evt.loaded) / file.size) * 100);
                setChunkProgress(p, chunkIndex + 1, totalChunks);
                setModalProgress(p);
                document.getElementById('uploadedSize').textContent = formatBytes(start + evt.loaded);
            };

            xhr.onload = function () {
                if (xhr.status === 200 || xhr.status === 201) {
                    chunkIndex++;
                    if (chunkIndex < totalChunks) {
                        uploadNextChunk();
                    } else {
                        // All chunks sent — handle final JSON
                        try {
                            const res = JSON.parse(xhr.responseText);
                            setChunkProgress(100, totalChunks, totalChunks);
                            setModalProgress(100);
                            document.getElementById('progressBar').classList.replace('bg-primary','bg-success');
                            document.getElementById('modalIcon').innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
                            document.getElementById('modalTitle').textContent    = i18n.complete;
                            document.getElementById('modalSubtitle').textContent = i18n.redirecting;
                            document.getElementById('doneMessage').textContent   = res.message;
                            document.getElementById('uploadDone').classList.remove('d-none');
                            document.getElementById('uploadSpeed').textContent   = '–';
                            setTimeout(() => { window.location.href = res.redirect; }, 1800);
                        } catch { showModalError(i18n.unexpected); }
                    }
                } else {
                    try {
                        const res = JSON.parse(xhr.responseText);
                        const msg = res.message || (res.errors ? Object.values(res.errors).flat().join(' ') : i18n.failed);
                        showModalError(msg);
                    } catch { showModalError('Server error: ' + xhr.status); }
                }
            };

            xhr.onerror = () => showModalError(i18n.networkError);

            xhr.open('POST', '{{ route("admin.imports.store") }}');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.send(fd);
        }

        uploadNextChunk();
    });

    // ── Helpers ─────────────────────────────────────────────────────────────
    function setChunkProgress(pct, current, total) {
        chunkBar.style.width = pct + '%';
        chunkPct.textContent = pct + '%';
        chunkLbl.textContent = i18n.chunkLabel + ' ' + current + ' / ' + total;
    }
    function setModalProgress(pct) {
        const bar = document.getElementById('progressBar');
        bar.style.width = pct + '%';
        const lbl = document.getElementById('modalPct');
        lbl.textContent  = pct + '%';
        lbl.style.color  = pct > 45 ? '#fff' : '#555';
    }
    function resetModal() {
        setModalProgress(0);
        document.getElementById('uploadDone').classList.add('d-none');
        document.getElementById('uploadError').classList.add('d-none');
        document.getElementById('modalTitle').textContent    = i18n.uploading;
        document.getElementById('modalSubtitle').textContent = i18n.pleaseWait;
        document.getElementById('modalIcon').innerHTML       = '<i class="bi bi-cloud-arrow-up text-primary"></i>';
        document.getElementById('progressBar').className     = 'progress-bar-upload bg-primary';
        const lbl = document.getElementById('modalPct');
        lbl.textContent = '0%';
        lbl.style.color = '#555';
    }
    function showModalError(msg) {
        document.getElementById('progressBar').classList.replace('bg-primary','bg-danger');
        document.getElementById('modalIcon').innerHTML       = '<i class="bi bi-exclamation-circle-fill text-danger"></i>';
        document.getElementById('modalTitle').textContent    = i18n.failed;
        document.getElementById('modalSubtitle').textContent = '';
        document.getElementById('errorMessage').textContent  = msg;
        document.getElementById('uploadError').classList.remove('d-none');
        uploadBtn.disabled = false;
    }
    function formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024, sizes = ['B','KB','MB','GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    document.getElementById('uploadModal').addEventListener('hidden.bs.modal', function () {
        if (fileInput.files.length) uploadBtn.disabled = false;
    });
})();
</script>
@endpush

