<?php

namespace App\Console\Commands;

use App\Support\SwedishCountyResolver;
use Illuminate\Console\Command;

/**
 * The imported "county" column carries the literal country name "Sweden" for
 * every existing row instead of a län, so browse-by-county only ever showed
 * one bogus value. Re-derives county from postal_code for every company
 * (see SwedishCountyResolver) — a one-off fix for data already in the table;
 * CompanyRowMapper does the same derivation for rows imported from now on.
 */
class BackfillCompanyCounties extends Command
{
    protected $signature = 'companies:backfill-counties';
    protected $description = 'Re-derive the county (län) column from postal_code for every company';

    public function handle(): int
    {
        $total = \DB::table('companies')->count();

        if ($total === 0) {
            $this->info('No companies to update.');
            return self::SUCCESS;
        }

        $this->info("Re-deriving county for {$total} companies…");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $unresolved = 0;

        \DB::table('companies')
            ->select('id', 'postal_code')
            ->orderBy('id')
            ->chunkById(2000, function ($rows) use (&$unresolved, $bar) {
                $updates = [];

                foreach ($rows as $row) {
                    $county = SwedishCountyResolver::resolve($row->postal_code);

                    if ($county === null) {
                        $unresolved++;
                    }

                    $updates[] = ['id' => $row->id, 'county' => $county];
                }

                $ids      = array_column($updates, 'id');
                $caseWhen = implode(' ', array_map(
                    fn ($u) => 'WHEN ' . $u['id'] . ' THEN ?',
                    $updates
                ));
                $countyValues = array_column($updates, 'county');
                $inList       = implode(',', $ids);

                \DB::statement(
                    "UPDATE companies SET county = CASE id {$caseWhen} END WHERE id IN ({$inList})",
                    $countyValues
                );

                $bar->advance(count($updates));
            });

        $bar->finish();
        $this->newLine();
        $this->info("Done. {$unresolved} companies had no resolvable postal code and were left without a county.");

        return self::SUCCESS;
    }
}
