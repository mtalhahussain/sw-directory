<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\CompanySearchService;
use App\Services\GoogleReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CompanyController extends Controller
{
    private const SIMILAR_COMPANIES_LIMIT = 5;

    private const DEFAULT_NEARBY_CITY = 'Stockholm';

    private const POPULAR_TRADES = [
        ['keyword' => 'Elektriker',  'lang_key' => 'trade_electrician', 'icon' => 'bi-lightning-charge'],
        ['keyword' => 'Målare',      'lang_key' => 'trade_painter',     'icon' => 'bi-brush'],
        ['keyword' => 'Rörmokare',   'lang_key' => 'trade_plumber',     'icon' => 'bi-droplet'],
        ['keyword' => 'Bilverkstad', 'lang_key' => 'trade_car_repair',  'icon' => 'bi-car-front'],
        ['keyword' => 'Frisör',      'lang_key' => 'trade_hairdresser', 'icon' => 'bi-scissors'],
        ['keyword' => 'Restaurang',  'lang_key' => 'trade_restaurant',  'icon' => 'bi-cup-hot'],
        ['keyword' => 'Tandläkare',  'lang_key' => 'trade_dentist',     'icon' => 'bi-emoji-smile'],
        ['keyword' => 'Advokat',     'lang_key' => 'trade_lawyer',      'icon' => 'bi-briefcase'],
        ['keyword' => 'Flyttfirma',  'lang_key' => 'trade_moving',      'icon' => 'bi-truck'],
        ['keyword' => 'Redovisning', 'lang_key' => 'trade_accounting',  'icon' => 'bi-calculator'],
    ];

    public function index(Request $request, CompanySearchService $searchService)
    {
        $search   = trim($request->input('q', ''));
        $county   = $request->input('county');
        $industry = $request->input('industry');
        $city     = $request->input('city');
        $trade    = trim($request->input('trade', ''));

        $isSearching = $search !== '' || $county !== null || $industry !== null || $city !== null || $trade !== '';

        // Cache dropdown data — scans 575K rows, changes only on import
        $counties = Cache::remember('companies:counties', 3600, fn() =>
            Company::active()->distinct()->orderBy('county')->pluck('county')->filter()->values()
        );

        $industries = Cache::remember('companies:industries', 3600, fn() =>
            Company::active()->distinct()->orderBy('industry_classification')
                   ->pluck('industry_classification', 'sni_code')->filter()
        );

        $tiers               = [];
        $noExactMatchMessage = null;

        if ($isSearching) {
            if ($trade !== '') {
                // Popular-search / nearby-you pill click — a plain industry-description
                // text filter, no smart tiered search involved (mirrors the county bypass below).
                $query = Company::active()->where('industry_classification', 'like', "%{$trade}%");
                if ($city !== null) {
                    $query->where('city', $city);
                }

                $companies = $query->prioritised()->paginate(20)->withQueryString();

                $tiers = [[
                    'key'       => 'exact',
                    'title'     => $city ? "Företag inom {$trade} i {$city}" : "Företag inom {$trade}",
                    'companies' => $companies,
                ]];
            } elseif ($county !== null && $city === null && $industry === null && $search === '') {
                // Plain "browse by county" pill click — no smart search involved.
                $query = Company::active()->where('county', $county);

                $companies = $query->prioritised()->paginate(20)->withQueryString();

                $tiers = [[
                    'key'       => 'exact',
                    'title'     => "Företag i {$county}",
                    'companies' => $companies,
                ]];
            } else {
                $result              = $searchService->search($search, $city, $industry, (int) $request->input('page', 1), $county);
                $tiers               = $result['tiers'];
                $noExactMatchMessage = $result['no_exact_match_message'];
            }
        }

        $exactTier = collect($tiers)->firstWhere('key', 'exact');

        if ($exactTier) {
            $exactTier['companies']->withQueryString();
        }

        $companiesCount   = null;
        $premiumSpotlight = collect();
        $nearbyCity       = null;
        $nearbyCounts     = collect();

        if (! $isSearching) {
            $companiesCount = Cache::remember('companies:active-count', 3600, fn() =>
                Company::active()->count()
            );

            $premiumSpotlight = Company::active()->where('is_premium', true)->inRandomOrder()->take(4)->get();

            $nearbyCity = $request->input('nearby_city', self::DEFAULT_NEARBY_CITY);

            $nearbyCounts = collect(self::POPULAR_TRADES)->take(6)->map(fn($t) => [
                'keyword'  => $t['keyword'],
                'lang_key' => $t['lang_key'],
                'icon'     => $t['icon'],
                'count'    => Company::active()
                    ->where('city', $nearbyCity)
                    ->where('industry_classification', 'like', "%{$t['keyword']}%")
                    ->count(),
            ]);
        }

        $popularTrades = self::POPULAR_TRADES;

        return view('companies.index', compact(
            'tiers', 'counties', 'industries', 'isSearching', 'noExactMatchMessage', 'exactTier',
            'companiesCount', 'premiumSpotlight', 'nearbyCity', 'nearbyCounts', 'popularTrades'
        ));
    }

    // ── Live search suggestions ────────────────────────────────────────────

    public function suggest(Request $request)
    {
        $q = trim($request->input('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $query = Company::active()->select('company_name', 'slug', 'city', 'organization_number');

        if (preg_match('/^[\d\s\-]{3,15}$/', $q)) {
            // Org-number prefix search
            $plain = preg_replace('/[\s\-]/', '', $q);
            $query->where(function ($sq) use ($q, $plain) {
                $sq->where('organization_number', 'like', $q . '%')
                   ->orWhere('organization_number', 'like', $plain . '%');
            });
        } else {
            // Try FULLTEXT first; if the term starts with a digit fall back to LIKE
            // because FULLTEXT ignores tokens that are purely numeric
            $words    = preg_split('/\s+/', $q);
            $safeTerm = implode(' ', array_map(
                fn($w) => '+' . preg_replace('/[+\-><()*~"@]+/', '', $w) . '*',
                array_filter($words)
            ));

            $firstWord    = $words[0] ?? '';
            $hasShortWord = collect($words)->contains(fn($w) => mb_strlen($w) <= 2);

            if (preg_match('/^\d/', $firstWord) || $hasShortWord) {
                // Fall back to LIKE when name starts with digit OR contains short tokens
                // (MySQL FULLTEXT ignores tokens ≤ 2 chars by default)
                $query->where('company_name', 'like', '%' . $q . '%');
            } else {
                $query->whereRaw('MATCH(company_name) AGAINST(? IN BOOLEAN MODE)', [$safeTerm]);
            }
        }

        $results = $query->limit(8)->get()->map(fn($c) => [
            'name' => $c->company_name,
            'slug' => $c->slug,
            'city' => $c->city,
            'org'  => $c->organization_number,
        ]);

        return response()->json($results);
    }

    public function show(string $slug, GoogleReviewService $googleReviewService)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->with(['financials', 'images', 'openingHours', 'socials', 'services', 'certifications', 'faqs'])
            ->firstOrFail();

        $view = $company->is_premium ? 'companies.show-premium' : 'companies.show';

        $similar = $this->similarCompanies($company);

        $googleReviews = ($company->is_premium && $company->google_place_id)
            ? $googleReviewService->getReviews($company)
            : null;

        return view($view, compact('company', 'similar', 'googleReviews'));
    }

    private function similarCompanies(Company $company)
    {
        if (blank($company->industry_classification)) {
            return collect();
        }

        $base = Company::active()
            ->where('id', '!=', $company->id)
            ->where('industry_classification', $company->industry_classification);

        if (filled($company->city)) {
            $sameCity = (clone $base)->where('city', $company->city)->limit(self::SIMILAR_COMPANIES_LIMIT)->get();

            if ($sameCity->isNotEmpty()) {
                return $sameCity;
            }
        }

        return $base->limit(self::SIMILAR_COMPANIES_LIMIT)->get();
    }
}

