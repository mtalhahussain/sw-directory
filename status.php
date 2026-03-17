<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$import = App\Models\Import::latest()->first();
echo "=== Import Status (" . date('H:i:s') . ") ===\n";
echo "Status      : " . $import->status . "\n";
echo "Processed   : " . number_format($import->processed_rows) . "\n";
echo "Success     : " . number_format($import->success_rows) . "\n";
echo "Duplicates  : " . number_format($import->duplicate_rows) . "\n";
echo "Failed      : " . number_format($import->failed_rows) . "\n";
echo "Error       : " . ($import->error_message ? substr($import->error_message, 0, 300) : 'none') . "\n";
echo "\n";
echo "Companies   : " . number_format(App\Models\Company::count()) . "\n";
echo "Financials  : " . number_format(App\Models\CompanyFinancial::count()) . "\n";
