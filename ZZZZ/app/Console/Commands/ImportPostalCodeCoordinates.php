<?php

namespace App\Console\Commands;

use App\Models\PostalCodeCoordinate;
use Illuminate\Console\Command;

class ImportPostalCodeCoordinates extends Command
{
    protected $signature = 'postal-codes:import {path : Path to a GeoNames-format SE.txt tab-separated file}';

    protected $description = 'Import Swedish postal code centroid coordinates from a GeoNames-format file';

    private const MIN_LAT = 54.0;
    private const MAX_LAT = 70.0;
    private const MIN_LNG = 9.0;
    private const MAX_LNG = 25.0;

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! file_exists($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }

        $grouped = [];
        $handle  = fopen($path, 'r');

        if ($handle === false) {
            $this->error("Unable to open file: {$path}");
            return self::FAILURE;
        }

        while (($line = fgets($handle)) !== false) {
            $cols = explode("\t", rtrim($line, "\n"));
            if (count($cols) < 11) {
                continue;
            }

            $postalCode = preg_replace('/\D/', '', $cols[1]);
            $lat        = (float) $cols[9];
            $lng        = (float) $cols[10];

            if ($postalCode === '' || $lat === 0.0 || $lng === 0.0) {
                continue;
            }

            if ($lat < self::MIN_LAT || $lat > self::MAX_LAT || $lng < self::MIN_LNG || $lng > self::MAX_LNG) {
                continue;
            }

            $grouped[$postalCode]['lat'][] = $lat;
            $grouped[$postalCode]['lng'][] = $lng;
        }
        fclose($handle);

        $now  = now();
        $rows = [];

        foreach ($grouped as $postalCode => $coords) {
            $rows[] = [
                'postal_code' => $postalCode,
                'latitude'    => array_sum($coords['lat']) / count($coords['lat']),
                'longitude'   => array_sum($coords['lng']) / count($coords['lng']),
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            PostalCodeCoordinate::upsert($chunk, ['postal_code'], ['latitude', 'longitude', 'updated_at']);
        }

        $this->info('Imported ' . count($rows) . ' postal code coordinates.');

        return self::SUCCESS;
    }
}
