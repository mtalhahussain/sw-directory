<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class CompanySearchService
{
    private const BROADEN_THRESHOLD = 300;
    private const TIER_LIMIT = 50;
    private const NEARBY_RADIUS_KM = 25;

    public function search(string $term = '', ?string $city = null, ?string $sniCode = null, int $page = 1, ?string $county = null): array
    {
        $term    = trim($term);
        $seenIds = [];
        $tiers   = [];

        $exact = $this->baseQuery($term, $city, $sniCode, $county)
            ->prioritised()
            ->paginate(20, ['*'], 'page', $page);

        $this->markSeen($seenIds, $exact->items());

        $tiers[] = [
            'key'       => 'exact',
            'title'     => $this->exactTitle($sniCode, $city),
            'companies' => $exact,
        ];

        if ($this->hasEnough($exact->total()) || ! $sniCode) {
            return ['tiers' => $tiers];
        }

        if ($city) {
            $sameCity = $this->broadenByColumn($sniCode, 'city', $city, $seenIds, $county);

            if ($sameCity->isNotEmpty()) {
                $this->markSeen($seenIds, $sameCity);
                $tiers[] = [
                    'key'       => 'same_city',
                    'title'     => "Fler företag i {$city}",
                    'companies' => $sameCity,
                ];
            }
        }

        if ($this->hasEnough(count($seenIds))) {
            return ['tiers' => $tiers];
        }

        $premium = $this->broadenByColumn($sniCode, 'is_premium', true, $seenIds, $county);

        if ($premium->isNotEmpty()) {
            $this->markSeen($seenIds, $premium);
            $tiers[] = [
                'key'       => 'premium',
                'title'     => 'Premium-företag',
                'companies' => $premium,
            ];
        }

        if ($this->hasEnough(count($seenIds))) {
            return ['tiers' => $tiers];
        }

        if ($city) {
            $centroid = $this->cityCentroid($city);

            if ($centroid) {
                [$latMin, $latMax, $lngMin, $lngMax] = $this->boundingBox(
                    $centroid['lat'],
                    $centroid['lng'],
                    self::NEARBY_RADIUS_KM
                );

                $nearbyQuery = Company::active()
                    ->where('sni_code', $sniCode)
                    ->where('city', '!=', $city)
                    ->whereNotIn('id', array_keys($seenIds))
                    ->whereBetween('latitude', [$latMin, $latMax])
                    ->whereBetween('longitude', [$lngMin, $lngMax]);

                if ($county) {
                    $nearbyQuery->where('county', $county);
                }

                $nearby = $nearbyQuery
                    ->prioritised()
                    ->limit(500)
                    ->get()
                    ->filter(fn ($c) => $this->distanceKm(
                        $centroid['lat'],
                        $centroid['lng'],
                        (float) $c->latitude,
                        (float) $c->longitude
                    ) <= self::NEARBY_RADIUS_KM)
                    ->take(self::TIER_LIMIT)
                    ->values();

                if ($nearby->isNotEmpty()) {
                    $this->markSeen($seenIds, $nearby);
                    $tiers[] = [
                        'key'       => 'nearby',
                        'title'     => 'Företag i närheten',
                        'companies' => $nearby,
                    ];
                }
            }
        }

        if ($this->hasEnough(count($seenIds))) {
            return ['tiers' => $tiers];
        }

        if ($city && ! $county) {
            $broaderCounty = Company::active()->where('city', $city)->whereNotNull('county')->orderBy('county')->value('county');

            if ($broaderCounty) {
                $broader = $this->broadenByColumn($sniCode, 'county', $broaderCounty, $seenIds);

                if ($broader->isNotEmpty()) {
                    $this->markSeen($seenIds, $broader);
                    $tiers[] = [
                        'key'       => 'county',
                        'title'     => "Företag i {$broaderCounty}",
                        'companies' => $broader,
                    ];
                }
            }
        }

        return ['tiers' => $tiers];
    }

    private function hasEnough(int $totalMatched): bool
    {
        return $totalMatched >= self::BROADEN_THRESHOLD;
    }

    private function broadenByColumn(string $sniCode, string $column, mixed $value, array $seenIds, ?string $county = null): \Illuminate\Support\Collection
    {
        $query = Company::active()
            ->where('sni_code', $sniCode)
            ->where($column, $value)
            ->whereNotIn('id', array_keys($seenIds));

        if ($county) {
            $query->where('county', $county);
        }

        return $query
            ->prioritised()
            ->limit(self::TIER_LIMIT)
            ->get();
    }

    private function cityCentroid(string $city): ?array
    {
        return Cache::remember("companies:city-centroid:{$city}", 3600, function () use ($city) {
            $row = Company::where('city', $city)->geocoded()
                ->selectRaw('AVG(latitude) as lat, AVG(longitude) as lng')
                ->first();

            if (! $row || $row->lat === null) {
                return null;
            }

            return ['lat' => (float) $row->lat, 'lng' => (float) $row->lng];
        });
    }

    private function boundingBox(float $lat, float $lng, float $radiusKm): array
    {
        $latDelta = $radiusKm / 111.0;
        $lngDelta = $radiusKm / (111.0 * max(cos(deg2rad($lat)), 0.000001));

        return [$lat - $latDelta, $lat + $latDelta, $lng - $lngDelta, $lng + $lngDelta];
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadiusKm * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function baseQuery(string $term, ?string $city, ?string $sniCode, ?string $county = null): Builder
    {
        $query = Company::active();

        if ($term !== '') {
            $query->where(function (Builder $q) use ($term) {
                if (preg_match('/^[\d\s\-]{5,15}$/', $term)) {
                    $plain = preg_replace('/[\s\-]/', '', $term);
                    $q->where('organization_number', 'like', $term . '%')
                      ->orWhere('organization_number', 'like', $plain . '%');
                } else {
                    $this->applyNameMatch($q, $term);
                }
            });
        }

        if ($city) {
            $query->where('city', $city);
        }

        if ($sniCode) {
            $query->where('sni_code', $sniCode);
        }

        if ($county) {
            $query->where('county', $county);
        }

        return $query;
    }

    private function applyNameMatch(Builder $query, string $term): void
    {
        $words        = preg_split('/\s+/', $term);
        $hasShortWord = collect($words)->contains(fn ($w) => mb_strlen($w) <= 2);
        $isMysql      = $query->getConnection()->getDriverName() === 'mysql';

        if (! $isMysql || $hasShortWord) {
            $query->where('company_name', 'like', '%' . $term . '%');
            return;
        }

        $safeTerm = implode(' ', array_map(
            fn ($w) => '+' . preg_replace('/[+\-><()*~"@]+/', '', $w) . '*',
            array_filter($words)
        ));

        $query->whereRaw('MATCH(company_name) AGAINST(? IN BOOLEAN MODE)', [$safeTerm]);
    }

    private function markSeen(array &$seenIds, iterable $companies): void
    {
        foreach ($companies as $company) {
            $seenIds[$company->id] = true;
        }
    }

    private function exactTitle(?string $sniCode, ?string $city): string
    {
        return $city ? "Sökresultat i {$city}" : 'Sökresultat';
    }
}
