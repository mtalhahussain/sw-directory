<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Company;
use App\Models\CompanyFinancial;

// Clean up the test data from debug_sql.php
DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::table('company_financials')->truncate();
DB::table('companies')->truncate();
DB::statement('SET FOREIGN_KEY_CHECKS=1');

// Reset the import record
$import = App\Models\Import::latest()->first();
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

echo "Import reset to pending. ID: " . $import->id . "\n";
echo "Companies: " . Company::count() . "\n";
echo "Financials: " . CompanyFinancial::count() . "\n";
echo "\nNow run: php artisan queue:work --once\n";
