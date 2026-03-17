<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Import;
use App\Jobs\ImportCompaniesJob;

// Clear failed jobs and any pending jobs
DB::table('failed_jobs')->truncate();
DB::table('jobs')->truncate();

// Clean companies/financials
DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::table('company_financials')->truncate();
DB::table('companies')->truncate();
DB::statement('SET FOREIGN_KEY_CHECKS=1');

// Reset import record
$import = Import::latest()->first();
$import->update([
    'status'         => 'pending',
    'processed_rows' => 0,
    'success_rows'   => 0,
    'failed_rows'    => 0,
    'duplicate_rows' => 0,
    'total_rows'     => 0,
    'error_message'  => null,
    'started_at'     => null,
    'completed_at'   => null,
]);

// Dispatch fresh job
ImportCompaniesJob::dispatch($import);

echo "Fresh job dispatched for Import ID: " . $import->id . "\n";
echo "Jobs in queue: " . DB::table('jobs')->count() . "\n";
echo "Companies: " . App\Models\Company::count() . "\n";
echo "Financials: " . App\Models\CompanyFinancial::count() . "\n";
echo "\nNow run: php artisan queue:work\n";
