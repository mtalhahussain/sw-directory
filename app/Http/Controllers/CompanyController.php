<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Setting;
use App\Services\CompanySearchService;
use App\Services\GoogleReviewService;
use App\Services\HomepageCacheWarmer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CompanyController extends Controller
{
    private const SIMILAR_COMPANIES_LIMIT = 5;

    private const DEFAULT_NEARBY_CITY = 'Stockholm';

    private const BROAD_CATEGORIES = [
        ['key' => 'construction', 'lang_key' => 'category_construction', 'icon' => 'bi-hammer',       'keywords' => ['Bygg', 'Anläggning', 'Snickare', 'Byggnads', 'Mark']],
        ['key' => 'automotive',   'lang_key' => 'category_automotive',   'icon' => 'bi-car-front',    'keywords' => ['Bilverkstad', 'Transport', 'Åkeri', 'Fordon', 'Bilhandel']],
        ['key' => 'restaurant',   'lang_key' => 'category_restaurant',   'icon' => 'bi-cup-hot',      'keywords' => ['Restaurang', 'Café', 'Livsmedel', 'Bageri', 'Pizzeria']],
        ['key' => 'legal',        'lang_key' => 'category_legal',        'icon' => 'bi-briefcase',    'keywords' => ['Advokat', 'Redovisning', 'Revisor', 'Juridik', 'Ekonomi']],
        ['key' => 'health',       'lang_key' => 'category_health',       'icon' => 'bi-heart-pulse',  'keywords' => ['Vård', 'Hälsa', 'Tandläkare', 'Läkare', 'Sjukvård']],
        ['key' => 'beauty',       'lang_key' => 'category_beauty',       'icon' => 'bi-flower1',      'keywords' => ['Frisör', 'Skönhet', 'Massage', 'Spa', 'Kosmetolog']],
        ['key' => 'property',     'lang_key' => 'category_property',     'icon' => 'bi-house-door',   'keywords' => ['Fastighet', 'Bostad', 'Mäklare', 'Förvaltning']],
        ['key' => 'it',           'lang_key' => 'category_it',           'icon' => 'bi-laptop',       'keywords' => ['Data', 'Telekom', 'Programvara', 'IT-']],
        ['key' => 'cleaning',     'lang_key' => 'category_cleaning',     'icon' => 'bi-stars',        'keywords' => ['Städ', 'Rengöring', 'Service']],
        ['key' => 'education',    'lang_key' => 'category_education',    'icon' => 'bi-mortarboard',  'keywords' => ['Utbildning', 'Skola', 'Förskola', 'Barnomsorg']],
    ];

    public function index(Request $request, CompanySearchService $searchService)
    {
        $search   = trim($request->input('q', ''));
        $county   = $request->input('county');
        $industry = $request->input('industry');
        $city     = $request->input('city');
        $trade    = trim(str_replace('%', '', $request->input('trade', '')));
        $category = $request->input('category');
        $premium  = $request->boolean('premium');

        $isSearching = $search !== '' || $county !== null || $industry !== null || $city !== null
            || $trade !== '' || $category !== null || $premium;

        // Cache dropdown data — scans 800K+ rows, changes only on import.
        // ImportCompaniesJob proactively refreshes these after each import, so
        // the long TTL here is just a safety net, not the primary refresh path.
        $counties = Cache::remember('companies:counties', Company::HOMEPAGE_CACHE_TTL, fn() =>
            Company::active()->distinct()->orderBy('county')->pluck('county')->filter()->values()
        );

        $industries = Cache::remember('companies:industries', Company::HOMEPAGE_CACHE_TTL, fn() =>
            Company::active()->select('sni_code', 'industry_classification')->distinct()
                   ->orderBy('industry_classification')
                   ->pluck('industry_classification', 'sni_code')->filter()->unique()
        );

        $tiers               = [];
        $noExactMatchMessage = null;

        if ($isSearching) {
            if ($trade !== '') {
                // Popular-search / nearby-you pill click — a plain industry-description
                // text filter, no smart tiered search involved (mirrors the county bypass below).
                $matchTerms = HomepageCacheWarmer::matchTermsFor($trade);
                $query = Company::active()->where(function ($sq) use ($matchTerms) {
                    foreach ($matchTerms as $term) {
                        $sq->orWhere('industry_classification', 'like', "%{$term}%");
                    }
                });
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
            } elseif ($category !== null) {
                // "Hitta företag efter bransch" broad-category card click.
                $broadCategory = collect(self::BROAD_CATEGORIES)->firstWhere('key', $category);

                $query = Company::active();

                if ($broadCategory) {
                    $query->where(function ($sq) use ($broadCategory) {
                        foreach ($broadCategory['keywords'] as $keyword) {
                            $sq->orWhere('industry_classification', 'like', "%{$keyword}%")
                               ->orWhere('sni_description', 'like', "%{$keyword}%");
                        }
                    });
                }

                $companies = $query->prioritised()->paginate(20)->withQueryString();

                $tiers = [[
                    'key'       => 'exact',
                    'title'     => $broadCategory ? __('companies.' . $broadCategory['lang_key']) : __('companies.browse_industry'),
                    'companies' => $companies,
                ]];
            } elseif ($premium) {
                // "Visa alla premium-företag" link.
                $companies = Company::active()->where('is_premium', true)->with('images')->prioritised()->paginate(20)->withQueryString();

                $tiers = [[
                    'key'       => 'exact',
                    'title'     => __('companies.premium_spotlight_title'),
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
            $companiesCount = Cache::remember('companies:active-count', Company::HOMEPAGE_CACHE_TTL, fn() =>
                Company::active()->count()
            );

            // Avoid ORDER BY RAND() (forces a full scan + filesort) — cache the premium
            // id pool briefly and sample in PHP instead.
            $premiumIds = Cache::remember('companies:premium-ids', 600, fn() =>
                Company::active()->where('is_premium', true)->pluck('id')
            );

            $premiumSpotlight = $premiumIds->isEmpty()
                ? collect()
                : Company::whereIn('id', $premiumIds->random(min(4, $premiumIds->count())))->with('images')->get();

            $nearbyCity = $request->input('nearby_city', self::DEFAULT_NEARBY_CITY);

            // Cached per city+trade — scans 575K rows via a leading-wildcard LIKE,
            // changes only on import, so a fresh homepage hit must never trigger it live.
            $nearbyCounts = collect(HomepageCacheWarmer::POPULAR_TRADES)->take(6)->map(fn($t) => [
                'keyword'  => $t['keyword'],
                'lang_key' => $t['lang_key'],
                'icon'     => $t['icon'],
                'count'    => Cache::remember("companies:nearby-count:{$nearbyCity}:{$t['keyword']}", Company::HOMEPAGE_CACHE_TTL, fn() =>
                    Company::active()
                        ->where('city', $nearbyCity)
                        ->where(function ($sq) use ($t) {
                            foreach ($t['match'] as $term) {
                                $sq->orWhere('industry_classification', 'like', "%{$term}%");
                            }
                        })
                        ->count()
                ),
            ]);
        }

        $popularTrades   = HomepageCacheWarmer::POPULAR_TRADES;
        $broadCategories = self::BROAD_CATEGORIES;
        $nearbyCities    = HomepageCacheWarmer::NEARBY_CITIES;
        $heroImagePath   = Setting::get('homepage_hero_image');

        return view('companies.index', compact(
            'tiers', 'counties', 'industries', 'isSearching', 'noExactMatchMessage', 'exactTier',
            'companiesCount', 'premiumSpotlight', 'nearbyCity', 'nearbyCounts', 'popularTrades', 'broadCategories',
            'nearbyCities', 'heroImagePath', 'premium'
        ));
    }

    // ── Live search suggestions ────────────────────────────────────────────

    public function suggest(Request $request)
    {
        $q = trim($request->input('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $query = Company::active()->select('company_name', 'slug', 'city', 'organization_number', 'logo_path');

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
            'logo' => $c->logo_path ? asset('storage/' . $c->logo_path) : null,
        ]);

        return response()->json($results);
    }

    public function show(string $slug, GoogleReviewService $googleReviewService)
    {
        $company = $this->resolveCompanyBySlug($slug);

        $view = $company->is_premium ? 'companies.show-premium' : 'companies.show';

        $similar = $this->similarCompanies($company);

        $googleReviews = ($company->is_premium && $company->google_place_id)
            ? $googleReviewService->getReviews($company)
            : null;

        $breadcrumbCategory = $this->matchBroadCategory($company);

        return view($view, compact('company', 'similar', 'googleReviews', 'breadcrumbCategory'));
    }

    private function resolveCompanyBySlug(string $slug): Company
    {
        // Mirror admin route-model binding (Company::resolveRouteBinding) exactly:
        // resolve by slug OR id, with no `active()` scope and including trashed,
        // so a company visible in admin also opens on the public foretag route
        // instead of 404ing — regardless of status or soft-delete.
        $company = Company::withTrashed()
            ->where(fn ($query) => $query->where('slug', $slug)->orWhere('id', $slug))
            ->with(['financials', 'images', 'openingHours', 'socials', 'services', 'certifications', 'faqs'])
            ->first();

        abort_if(is_null($company), 404);

        return $company;
    }

    private function matchBroadCategory(Company $company): ?array
    {
        $haystack = mb_strtolower($company->industry_classification . ' ' . $company->sni_description);

        if (trim($haystack) === '') {
            return null;
        }

        foreach (self::BROAD_CATEGORIES as $category) {
            foreach ($category['keywords'] as $keyword) {
                if (str_contains($haystack, mb_strtolower($keyword))) {
                    return $category;
                }
            }
        }

        return null;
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

