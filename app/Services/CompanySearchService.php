<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

class CompanySearchService
{
    private const BROADEN_THRESHOLD = 10;
    private const TIER_LIMIT = 12;

    public function search(string $term = '', ?string $city = null, ?string $sniCode = null, int $page = 1): array
    {
        $term    = trim($term);
        $seenIds = [];
        $tiers   = [];

        $exact = $this->baseQuery($term, $city, $sniCode)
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
            $sameCity = Company::active()
                ->where('sni_code', $sniCode)
                ->where('city', $city)
                ->whereNotIn('id', array_keys($seenIds))
                ->prioritised()
                ->limit(self::TIER_LIMIT)
                ->get();

            if ($sameCity->isNotEmpty()) {
                $this->markSeen($seenIds, $sameCity);
                $tiers[] = [
                    'key'       => 'same_city',
                    'title'     => "Fler företag i {$city}",
                    'companies' => $sameCity,
                ];
            }
        }

        if ($this->hasEnough($exact->total()) || ! $sniCode) {
            return ['tiers' => $tiers];
        }

        $premium = Company::active()
            ->where('sni_code', $sniCode)
            ->where('is_premium', true)
            ->whereNotIn('id', array_keys($seenIds))
            ->prioritised()
            ->limit(self::TIER_LIMIT)
            ->get();

        if ($premium->isNotEmpty()) {
            $this->markSeen($seenIds, $premium);
            $tiers[] = [
                'key'       => 'premium',
                'title'     => 'Premium-företag',
                'companies' => $premium,
            ];
        }

        return ['tiers' => $tiers];
    }

    private function hasEnough(int $totalMatched): bool
    {
        return $totalMatched >= self::BROADEN_THRESHOLD;
    }

    private function baseQuery(string $term, ?string $city, ?string $sniCode): Builder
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
