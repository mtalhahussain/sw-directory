<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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

        if ($city) {
            $cityPremium = $this->runTier($seenIds, true, function (Builder $q) use ($city, $sniCode, $county) {
                $q->where('city', $city);
                if ($sniCode) {
                    $q->where('sni_code', $sniCode);
                }
                if ($county) {
                    $q->where('county', $county);
                }
            });

            if ($cityPremium->isNotEmpty()) {
                $this->markSeen($seenIds, $cityPremium);
                $tiers[] = ['key' => 'city_premium', 'title' => "Premium-företag i {$city}", 'companies' => $cityPremium];
            }
        }

        $exactBase = $this->baseQuery($term, $city, $sniCode, $county)
            ->whereNotIn('id', array_keys($seenIds));

        $exact = (clone $exactBase)->prioritised()->paginate(20, ['*'], 'page', $page);

        $tiers[] = ['key' => 'exact', 'title' => $this->exactTitle($sniCode, $city), 'companies' => $exact];

        $totalAfterExact = count($seenIds) + $exact->total();

        // Mark every company matching the exact criteria as seen — not just the ids on
        // the current page — so a company that matches the search term but isn't shown
        // on this page can't re-surface in a broader tier (which doesn't filter by term).
        foreach ((clone $exactBase)->pluck('id') as $id) {
            $seenIds[$id] = true;
        }

        if ($this->hasEnough($totalAfterExact)) {
            return $this->finalize($tiers);
        }

        if ($city) {
            $cityOther = $this->runTier($seenIds, false, function (Builder $q) use ($city, $sniCode, $county) {
                $q->where('city', $city);
                if ($sniCode) {
                    $q->where('sni_code', $sniCode);
                }
                if ($county) {
                    $q->where('county', $county);
                }
            });

            if ($cityOther->isNotEmpty()) {
                $this->markSeen($seenIds, $cityOther);
                $tiers[] = ['key' => 'city_other', 'title' => "Fler företag i {$city}", 'companies' => $cityOther];
            }

            if ($this->hasEnough(count($seenIds))) {
                return $this->finalize($tiers);
            }
        }

        if ($city) {
            $centroid = $this->cityCentroid($city);

            if ($centroid) {
                foreach ([true, false] as $onlyPremium) {
                    $nearby = $this->runNearbyTier($seenIds, $onlyPremium, $centroid, $city, $sniCode, $county);

                    if ($nearby->isNotEmpty()) {
                        $this->markSeen($seenIds, $nearby);
                        $tiers[] = [
                            'key'       => $onlyPremium ? 'nearby_premium' : 'nearby_other',
                            'title'     => $onlyPremium ? 'Premium-företag i närheten' : 'Företag i närheten',
                            'companies' => $nearby,
                        ];
                    }

                    if ($this->hasEnough(count($seenIds))) {
                        return $this->finalize($tiers);
                    }
                }
            }
        }

        $resolvedCounty = $county;
        if (! $resolvedCounty && $city) {
            $resolvedCounty = Company::active()->where('city', $city)->whereNotNull('county')->orderBy('county')->value('county');
        }

        if ($resolvedCounty) {
            foreach ([true, false] as $onlyPremium) {
                $countyTier = $this->runTier($seenIds, $onlyPremium, function (Builder $q) use ($resolvedCounty, $sniCode) {
                    $q->where('county', $resolvedCounty);
                    if ($sniCode) {
                        $q->where('sni_code', $sniCode);
                    }
                });

                if ($countyTier->isNotEmpty()) {
                    $this->markSeen($seenIds, $countyTier);
                    $tiers[] = [
                        'key'       => $onlyPremium ? 'county_premium' : 'county_other',
                        'title'     => $onlyPremium ? "Premium-företag i {$resolvedCounty}" : "Företag i {$resolvedCounty}",
                        'companies' => $countyTier,
                    ];
                }

                if ($this->hasEnough(count($seenIds))) {
                    return $this->finalize($tiers);
                }
            }
        }

        foreach ([true, false] as $onlyPremium) {
            $nationwide = $this->runTier($seenIds, $onlyPremium, function (Builder $q) use ($sniCode, $county) {
                if ($sniCode) {
                    $q->where('sni_code', $sniCode);
                }
                if ($county) {
                    $q->where('county', $county);
                }
            });

            if ($nationwide->isNotEmpty()) {
                $this->markSeen($seenIds, $nationwide);
                $tiers[] = [
                    'key'       => $onlyPremium ? 'nationwide_premium' : 'nationwide_other',
                    'title'     => $onlyPremium ? 'Premium-företag i hela landet' : 'Fler företag i hela landet',
                    'companies' => $nationwide,
                ];
            }

            if ($this->hasEnough(count($seenIds))) {
                return $this->finalize($tiers);
            }
        }

        $any = Company::active()
            ->when($county, fn (Builder $q) => $q->where('county', $county))
            ->whereNotIn('id', array_keys($seenIds))
            ->prioritised()
            ->limit(self::TIER_LIMIT)
            ->get();

        if ($any->isNotEmpty()) {
            $this->markSeen($seenIds, $any);
            $tiers[] = ['key' => 'nationwide_any', 'title' => 'Andra företag som kan intressera dig', 'companies' => $any];
        }

        return $this->finalize($tiers);
    }

    private function runTier(array $seenIds, bool $onlyPremium, \Closure $applyScope): Collection
    {
        $query = Company::active()->where('is_premium', $onlyPremium);
        $applyScope($query);

        return $query
            ->whereNotIn('id', array_keys($seenIds))
            ->prioritised()
            ->limit(self::TIER_LIMIT)
            ->get();
    }

    private function runNearbyTier(array $seenIds, bool $onlyPremium, array $centroid, string $city, ?string $sniCode, ?string $county): Collection
    {
        [$latMin, $latMax, $lngMin, $lngMax] = $this->boundingBox($centroid['lat'], $centroid['lng'], self::NEARBY_RADIUS_KM);

        $query = Company::active()
            ->where('is_premium', $onlyPremium)
            ->where('city', '!=', $city)
            ->whereNotIn('id', array_keys($seenIds))
            ->whereBetween('latitude', [$latMin, $latMax])
            ->whereBetween('longitude', [$lngMin, $lngMax]);

        if ($sniCode) {
            $query->where('sni_code', $sniCode);
        }

        if ($county) {
            $query->where('county', $county);
        }

        return $query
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
    }

    private function finalize(array $tiers): array
    {
        $exactTier  = collect($tiers)->firstWhere('key', 'exact');
        $exactEmpty = ! $exactTier || $exactTier['companies']->total() === 0;

        $message = null;

        if ($exactEmpty) {
            $otherCount = collect($tiers)
                ->reject(fn ($t) => $t['key'] === 'exact')
                ->sum(fn ($t) => $t['companies']->count());

            if ($otherCount > 0) {
                $message = "Ingen exakt träff, men här är {$otherCount} relevanta företag som kan intressera dig";
            }
        }

        return ['tiers' => $tiers, 'no_exact_match_message' => $message];
    }

    private function hasEnough(int $totalMatched): bool
    {
        return $totalMatched >= self::BROADEN_THRESHOLD;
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
