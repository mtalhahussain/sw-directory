<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BackfillCompanySlugs extends Command
{
    protected $signature   = 'companies:backfill-slugs';
    protected $description = 'Back-fill slug column for companies that have no slug';

    public function handle(): int
    {
        $total = \DB::table('companies')->whereNull('slug')->orWhere('slug', '')->count();

        if ($total === 0) {
            $this->info('All companies already have slugs.');
            return self::SUCCESS;
        }

        $this->info("Back-filling slugs for {$total} companies…");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        // Track all slugs in memory to detect collisions without extra DB queries
        $taken = \DB::table('companies')
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->pluck('id', 'slug')   // slug => id
            ->toArray();

        \DB::table('companies')
            ->where(fn ($q) => $q->whereNull('slug')->orWhere('slug', ''))
            ->orderBy('id')
            ->chunk(1000, function ($rows) use (&$taken, $bar) {
                $updates = [];

                foreach ($rows as $row) {
                    $base   = Str::slug($row->company_name ?? 'company');
                    $suffix = preg_replace('/\D/', '', $row->organization_number ?? '');
                    $slug   = $suffix ? $base . '-' . $suffix : $base;

                    // De-duplicate in-memory
                    if (isset($taken[$slug])) {
                        $slug .= '-' . $row->id;
                    }

                    $taken[$slug] = $row->id;
                    $updates[]    = ['id' => $row->id, 'slug' => $slug];
                }

                // Bulk UPDATE via CASE WHEN for the whole chunk
                if (empty($updates)) {
                    return;
                }

                $ids       = array_column($updates, 'id');
                $caseWhen  = implode(' ', array_map(
                    fn ($u) => "WHEN {$u['id']} THEN ?",
                    $updates
                ));
                $slugValues = array_column($updates, 'slug');
                $inList     = implode(',', $ids);

                \DB::statement(
                    "UPDATE companies SET slug = CASE id {$caseWhen} END WHERE id IN ({$inList})",
                    $slugValues
                );

                $bar->advance(count($updates));
            });

        $bar->finish();
        $this->newLine();
        $this->info('Done.');

        return self::SUCCESS;
    }
}
