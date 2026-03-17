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

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:512000'],
        ]);

        $file             = $request->file('file');
        $originalFilename = $file->getClientOriginalName();
        $storedPath       = $file->store('imports');

        $import = Import::create([
            'file_path'         => $storedPath,
            'original_filename' => $originalFilename,
            'status'            => 'pending',
        ]);

        ImportCompaniesJob::dispatch($import);

        return response()->json([
            'success'  => true,
            'message'  => "File \"{$originalFilename}\" uploaded successfully. Import is running in background.",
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
        if (! Storage::exists($import->file_path)) {
            return back()->with('error', 'File no longer exists on disk. Please upload again.');
        }

        // Reset counters and status back to pending
        $import->update([
            'status'            => 'pending',
            'processed_rows'    => 0,
            'success_rows'      => 0,
            'failed_rows'       => 0,
            'duplicate_rows'    => 0,
            'error_message'     => null,
            'started_at'        => null,
            'completed_at'      => null,
        ]);

        ImportCompaniesJob::dispatch($import);

        return redirect()->route('admin.imports.show', $import)
                         ->with('success', 'Import has been re-queued.');
    }
}
