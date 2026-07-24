<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\PostalCodeCoordinate;
use Illuminate\Console\Command;

class GeocodeCompanies extends Command
{
    protected $signature = 'companies:geocode';

    protected $description = 'Backfill latitude/longitude for companies missing coordinates, using their postal code';

    public function handle(): int
    {
        $count = 0;

        Company::whereNull('latitude')
            ->whereNotNull('postal_code')
            ->chunkById(500, function ($companies) use (&$count) {
                foreach ($companies as $company) {
                    $normalized = preg_replace('/\D/', '', (string) $company->postal_code);

                    $coordinate = PostalCodeCoordinate::where('postal_code', $normalized)->first();

                    if (! $coordinate) {
                        continue;
                    }

                    $company->update([
                        'latitude'  => $coordinate->latitude,
                        'longitude' => $coordinate->longitude,
                    ]);

                    $count++;
                }
            });

        $this->info("Geocoded {$count} companies.");

        return self::SUCCESS;
    }
}
