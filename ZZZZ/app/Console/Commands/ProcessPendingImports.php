<?php

namespace App\Console\Commands;

use App\Jobs\ImportCompaniesJob;
use App\Models\Import;
use Illuminate\Console\Command;

/**
 * Processes one pending import directly (no queue worker needed).
 *
 * Perfect for shared hosting cron:
 *   * * * * *  php /path/to/artisan import:process >> /dev/null 2>&1
 *
 * Or trigger manually from the admin UI via the "Run Now" button.
 */
class ProcessPendingImports extends Command
{
    protected $signature   = 'import:process {--id= : Process a specific import by ID}';
    protected $description = 'Process pending imports directly — no queue worker required (shared hosting friendly)';

    public function handle(): int
    {
        $query = Import::where('status', 'pending')->oldest();

        if ($id = $this->option('id')) {
            $query->where('id', (int) $id);
        }

        $import = $query->first();

        if (! $import) {
            $this->info('No pending imports found.');
            return Command::SUCCESS;
        }

        $this->info("Processing import #{$import->id}: {$import->original_filename}");

        try {
            // Run the job directly in this process — bypasses the queue entirely.
            // set_time_limit(0) is already called inside ImportCompaniesJob::handle().
            (new ImportCompaniesJob($import))->handle();

            $this->info("✓ Import #{$import->id} completed — {$import->fresh()->success_rows} rows inserted.");
        } catch (\Throwable $e) {
            $this->error("✗ Import #{$import->id} failed: " . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
