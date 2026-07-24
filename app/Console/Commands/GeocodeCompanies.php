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
                // Normalize postal codes once and batch the lookup into a single query per chunk
                $normalizedByCompanyId = $companies->mapWithKeys(
                    fn ($company) => [$company->id => preg_replace('/\D/', '', (string) $company->postal_code)]
                );

                $coordinatesByPostalCode = PostalCodeCoordinate::whereIn('postal_code', $normalizedByCompanyId->unique()->values())
                    ->get()
                    ->keyBy('postal_code');

                foreach ($companies as $company) {
                    $normalized = $normalizedByCompanyId[$company->id];

                    $coordinate = $coordinatesByPostalCode->get($normalized);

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
