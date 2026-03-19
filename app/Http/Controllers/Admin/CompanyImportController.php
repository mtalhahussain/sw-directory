<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ImportCompaniesJob;
use App\Models\Import;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyImportController extends Controller
{
    public function index(): View
    {
        $imports = Import::latest()->paginate(20);

        return view('admin.imports.index', compact('imports'));
    }

    public function create(): View
    {
        return view('admin.imports.create');
    }

    // ── Chunked upload ────────────────────────────────────────────────────────
    // Each request carries one 2 MB slice.  The slices are appended to a temp
    // file identified by a UUID that the browser generates once per session.
    // On the final slice the temp file is moved to its permanent location and
    // the import job is dispatched. This avoids any single large HTTP request
    // and makes the upload work within shared-hosting proxy timeouts (60 s).

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file'        => ['required', 'file'],   // raw chunk — no mime sniff on partials
            'upload_uuid' => ['required', 'string', 'regex:/^[0-9a-f\-]{36}$/i'],
            'chunk'       => ['required', 'integer', 'min:0'],
            'chunks'      => ['required', 'integer', 'min:1', 'max:10000'],
            'filename'    => ['required', 'string', 'max:255', 'regex:/\.(xlsx|xls|csv)$/i'],
        ]);

        $uuid        = $request->input('upload_uuid');
        $chunkIndex  = (int) $request->input('chunk');
        $totalChunks = (int) $request->input('chunks');
        $origName    = $request->input('filename');

        // Security: prevent path traversal in UUID
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uuid)) {
            return response()->json(['message' => 'Invalid upload session.'], 422);
        }

        // Validate extension from original filename (mime sniffing fails on partial chunks)
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return response()->json(['message' => 'File must be xlsx, xls, or csv.'], 422);
        }

        $tmpDir  = storage_path('app/private/imports/tmp');
        $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . $uuid . '.tmp';

        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        // Append chunk data
        file_put_contents(
            $tmpFile,
            file_get_contents($request->file('file')->getRealPath()),
            FILE_APPEND | LOCK_EX
        );

        // Not the last slice — acknowledge and wait for the next one
        if ($chunkIndex < $totalChunks - 1) {
            return response()->json(['success' => true, 'chunk' => $chunkIndex]);
        }

        // ── Last slice: finalize ──────────────────────────────────────────────
        $finalRel  = 'imports/' . $uuid . '.' . $ext;          // relative to storage/app/private/
        $finalAbs  = storage_path('app/private/' . $finalRel);

        rename($tmpFile, $finalAbs);

        $import = Import::create([
            'file_path'         => $finalRel,
            'original_filename' => $origName,
            'status'            => 'pending',
        ]);

        ImportCompaniesJob::dispatch($import);

        return response()->json([
            'success'  => true,
            'message'  => "File \"{$origName}\" uploaded. Import queued.",
            'redirect' => route('admin.imports.show', $import),
        ]);
    }

    public function show(Import $import): View
    {
        return view('admin.imports.show', compact('import'));
    }

    public function statusJson(Import $import): JsonResponse
    {
        $import->refresh();
        $colours = ['completed' => 'success', 'failed' => 'danger', 'processing' => 'warning', 'pending' => 'secondary'];

        return response()->json([
            'status'          => $import->status,
            'status_label'    => ucfirst($import->status),
            'status_colour'   => $colours[$import->status] ?? 'secondary',
            'total_rows'      => $import->total_rows,
            'processed_rows'  => $import->processed_rows,
            'success_rows'    => $import->success_rows,
            'duplicate_rows'  => $import->duplicate_rows,
            'failed_rows'     => $import->failed_rows,
            'progress'        => $import->total_rows > 0
                                    ? min(100, round($import->processed_rows / $import->total_rows * 100))
                                    : 0,
            'started_at'      => $import->started_at?->format('Y-m-d H:i:s'),
            'completed_at'    => $import->completed_at?->format('Y-m-d H:i:s'),
            'duration'        => $import->duration,
            'error_message'   => $import->error_message,
            'active'          => in_array($import->status, ['pending', 'processing']),
        ]);
    }

    public function retry(Import $import): RedirectResponse
    {
        if ($import->status === 'completed') {
            return back()->with('error', 'This import already completed successfully.');
        }

        if (! Storage::exists($import->file_path)) {
            return back()->with('error', 'File no longer exists on disk. Please upload again.');
        }

        // For a stuck 'processing' restart, keep success_rows as a baseline so the
        // job knows how many rows were already written in the previous partial run.
        $resetData = [
            'status'         => 'pending',
            'processed_rows' => 0,
            'failed_rows'    => 0,
            'duplicate_rows' => 0,
            'error_message'  => null,
            'started_at'     => null,
            'completed_at'   => null,
        ];
        if ($import->status !== 'processing') {
            $resetData['success_rows'] = 0;
            $resetData['total_rows']   = 0;
        }
        $import->update($resetData);

        ImportCompaniesJob::dispatch($import);

        return redirect()->route('admin.imports.show', $import)
                         ->with('success', 'Import has been re-queued.');
    }

    // ── Manual trigger for shared hosting (no persistent queue worker) ────────
    // Spawns `php artisan import:process --id=X` as a background process so the
    // HTTP response is returned immediately without waiting for the full import.

    public function processNow(Import $import): JsonResponse
    {
        if (! in_array($import->status, ['pending', 'failed', 'processing'])) {
            return response()->json(['message' => 'Import is already ' . $import->status . '.'], 422);
        }

        if (! Storage::exists($import->file_path)) {
            return response()->json(['message' => 'Import file not found on disk.'], 422);
        }

        // For a stuck 'processing' restart, keep success_rows as a baseline so the
        // job knows how many rows were already written in the previous partial run.
        $resetData = [
            'status'         => 'pending',
            'processed_rows' => 0,
            'failed_rows'    => 0,
            'duplicate_rows' => 0,
            'error_message'  => null,
            'started_at'     => null,
            'completed_at'   => null,
        ];
        if ($import->status !== 'processing') {
            $resetData['success_rows'] = 0;
            $resetData['total_rows']   = 0;
        }
        $import->update($resetData);

        $artisan = PHP_BINARY . ' ' . escapeshellarg(base_path('artisan'));
        $cmd     = $artisan . ' import:process --id=' . (int) $import->id;

        if (PHP_OS_FAMILY === 'Windows') {
            pclose(popen('start /B ' . $cmd, 'r'));
        } else {
            exec($cmd . ' > /dev/null 2>&1 &');
        }

        return response()->json(['success' => true, 'message' => 'Processing started.']);
    }
}
