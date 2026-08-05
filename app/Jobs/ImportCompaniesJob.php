<?php

namespace App\Jobs;

use App\Imports\CompanyRowMapper;
use App\Models\CompanyFinancial;
use App\Models\Import;
use App\Services\HomepageCacheWarmer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class ImportCompaniesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 7200;
    public int $tries   = 1;
    public int $maxExceptions = 1;

    public function __construct(private readonly Import $importRecord) {}

    public function handle(): void
    {
       
        ini_set('memory_limit', '-1');

        $this->importRecord->markProcessing();

        try {
            $filePath = storage_path('app/private/' . $this->importRecord->file_path);

            if (! file_exists($filePath)) {
                throw new \RuntimeException("Import file not found: {$filePath}");
            }

            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            if ($ext === 'csv') {
                $this->importCsv($filePath);
            } else {
                
                $this->importXlsx($filePath);
            }

            $this->importRecord->markCompleted();

            // Recompute every homepage cache now, in this background job, so the
            // next real visitor never pays the cold full-table-scan cost.
            HomepageCacheWarmer::refresh();

            Log::info('ImportCompaniesJob completed', [
                'import_id'    => $this->importRecord->id,
                'success_rows' => $this->importRecord->success_rows,
                'failed_rows'  => $this->importRecord->failed_rows,
            ]);
        } catch (\Throwable $e) {
            $this->importRecord->markFailed($e->getMessage());

            Log::error('ImportCompaniesJob failed', [
                'import_id' => $this->importRecord->id,
                'error'     => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    // ── XLSX reader: uses OpenSpout (streaming) when available on the server,
    // falls back to PhpSpreadsheet (bundled with maatwebsite/excel) on shared
    // hosts where OpenSpout is not installed.

    private function importXlsx(string $filePath): void
    {
        if (class_exists(\OpenSpout\Reader\XLSX\Reader::class)) {
            // Streaming SAX reader — O(1) memory
            $reader = new \OpenSpout\Reader\XLSX\Reader();
            $reader->open($filePath);
            $rows = (static function () use ($reader) {
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $rowObj) {
                        yield array_map(fn ($cell) => $cell->getValue(), $rowObj->getCells());
                    }
                    break; // first sheet only
                }
                $reader->close();
            })();
        } else {
            // Fallback: PhpSpreadsheet ships with maatwebsite/excel (always required)
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $worksheet   = $spreadsheet->getActiveSheet();
            $rows = (static function () use ($worksheet, &$spreadsheet) {
                foreach ($worksheet->getRowIterator() as $rowObj) {
                    $iter = $rowObj->getCellIterator();
                    $iter->setIterateOnlyExistingCells(false);
                    $cells = [];
                    foreach ($iter as $cell) {
                        $cells[] = $cell->getValue();
                    }
                    yield $cells;
                }
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            })();
        }

        $this->processXlsxRows($rows);
    }

    private function processXlsxRows(\Generator $rows): void
    {
        $mapper    = new CompanyRowMapper();
        $chunkSize = 500;

        // If this is a forced restart of a stuck 'processing' import, success_rows
        // already holds the rows inserted in the previous partial run (controller
        // preserved it instead of resetting to 0). We capture it here BEFORE any
        // incrementProcessed() calls modify it during this run.
        $baseSuccess = (int) ($this->importRecord->success_rows ?? 0);

        // Snapshot DB count before we start — used for final reconciliation
        $countBefore = CompanyFinancial::count();

        $headers        = null;
        $upsertData     = [];
        $skippedCount   = 0;
        $failedCount    = 0;
        $totalFailed    = 0;  // accumulated across all chunks
        $totalRows      = 0;

        DB::disableQueryLog();

        foreach ($rows as $cells) {
            // First row → headers
            if ($headers === null) {
                $headers = $cells;
                // Strip UTF-8 BOM from first header
                if (! empty($headers[0])) {
                    $headers[0] = ltrim((string) $headers[0], "\xEF\xBB\xBF");
                }
                continue;
            }

            $totalRows++;

            // Pad / trim to header count so array_combine never fails
            $cells = array_slice(
                array_pad($cells, count($headers), null),
                0,
                count($headers)
            );

            $row = array_combine($headers, $cells);

            try {
                $mapped = $mapper->mapRow($row);
                if ($mapped !== null) {
                    $upsertData[] = $mapped;
                } else {
                    $skippedCount++;
                }
            } catch (\Throwable $e) {
                $failedCount++;
                Log::warning('XLSX import: row skipped', ['error' => $e->getMessage()]);
            }

            // Flush chunk to DB
            if (count($upsertData) >= $chunkSize) {
                $result = $mapper->bulkUpsert($upsertData);
                $this->importRecord->incrementProcessed(
                    $result['inserted'],
                    $failedCount,
                    $result['duplicates'] + $skippedCount
                );
                $totalFailed  += $failedCount;
                $upsertData   = [];
                $skippedCount = 0;
                $failedCount  = 0;
            }
        }

        // Flush remaining rows
        if (! empty($upsertData)) {
            $result = $mapper->bulkUpsert($upsertData);
            $this->importRecord->incrementProcessed(
                $result['inserted'],
                $failedCount,
                $result['duplicates'] + $skippedCount
            );
            $totalFailed += $failedCount;
        } elseif ($skippedCount > 0 || $failedCount > 0) {
            $this->importRecord->incrementProcessed(0, $failedCount, $skippedCount);
            $totalFailed += $failedCount;
        }

        // ── Final reconciliation: set ground-truth values ─────────────────────
        // $baseSuccess = rows already in DB from a previous partial run (0 for fresh imports)
        // $actualInserted = rows newly written to DB during THIS run
        // Total success = both combined; duplicate = rows in file not inserted by either run
        $actualInserted = CompanyFinancial::count() - $countBefore;
        $totalSuccess   = $baseSuccess + max(0, $actualInserted);
        $this->importRecord->update([
            'total_rows'     => $totalRows,
            'processed_rows' => $totalRows,
            'success_rows'   => $totalSuccess,
            'duplicate_rows' => max(0, $totalRows - $totalSuccess - $totalFailed),
            'failed_rows'    => $totalFailed,
        ]);
    }

    // ── True streaming CSV reader — O(1) memory regardless of file size ───────

    private function importCsv(string $filePath): void
    {
        $mapper    = new CompanyRowMapper();
        $chunkSize = 500;

        // Capture baseline from any previous partial run (see processXlsxRows comment)
        $baseSuccess = (int) ($this->importRecord->success_rows ?? 0);

        $file = new \SplFileObject($filePath, 'r');
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY | \SplFileObject::DROP_NEW_LINE);

        // ── Count total data rows for the progress bar ────────────────────────
        $totalRows = 0;
        $file->seek(PHP_INT_MAX);
        $totalRows = max(0, $file->key() - 1); // subtract header
        $file->rewind();
        $this->importRecord->update(['total_rows' => $totalRows]);

        // Snapshot DB count before we start — used for final reconciliation
        $countBefore = CompanyFinancial::count();

        // ── Read header row ───────────────────────────────────────────────────
        $headers = $file->current();
        $file->next();

        // Strip UTF-8 BOM from first header cell if present
        if (! empty($headers[0])) {
            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        }

        DB::disableQueryLog();

        $upsertData   = [];
        $skippedCount = 0;
        $failedCount  = 0;
        $totalFailed  = 0;  // accumulated across all chunks

        // ── Stream rows ───────────────────────────────────────────────────────
        while (! $file->eof()) {
            $rawRow = $file->current();
            $file->next();

            if ($rawRow === false || $rawRow === [null]) {
                continue;
            }

            // Combine headers + values into associative array
            $row = array_combine($headers, array_pad($rawRow, count($headers), null));

            if ($row === false) {
                $failedCount++;
                continue;
            }

            try {
                $mapped = $mapper->mapRow($row);
                if ($mapped !== null) {
                    $upsertData[] = $mapped;
                } else {
                    $skippedCount++;
                }
            } catch (\Throwable $e) {
                $failedCount++;
                Log::warning('CSV import: row skipped', ['error' => $e->getMessage()]);
            }

            // Flush chunk to DB
            if (count($upsertData) >= $chunkSize) {
                $result = $mapper->bulkUpsert($upsertData);
                $this->importRecord->incrementProcessed(
                    $result['inserted'],
                    $failedCount,
                    $result['duplicates'] + $skippedCount
                );
                $totalFailed  += $failedCount;
                $upsertData   = [];
                $skippedCount = 0;
                $failedCount  = 0;
            }
        }

        // Flush remaining rows
        if (! empty($upsertData)) {
            $result = $mapper->bulkUpsert($upsertData);
            $this->importRecord->incrementProcessed(
                $result['inserted'],
                $failedCount,
                $result['duplicates'] + $skippedCount
            );
            $totalFailed += $failedCount;
        } elseif ($skippedCount > 0 || $failedCount > 0) {
            $this->importRecord->incrementProcessed(0, $failedCount, $skippedCount);
            $totalFailed += $failedCount;
        }

        // ── Final reconciliation: set ground-truth values ─────────────────────
        $actualInserted = CompanyFinancial::count() - $countBefore;
        $totalSuccess   = $baseSuccess + max(0, $actualInserted);
        $this->importRecord->update([
            'processed_rows' => $totalRows,
            'success_rows'   => $totalSuccess,
            'duplicate_rows' => max(0, $totalRows - $totalSuccess - $totalFailed),
            'failed_rows'    => $totalFailed,
        ]);
    }
}

