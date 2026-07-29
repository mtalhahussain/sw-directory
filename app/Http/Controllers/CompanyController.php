<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\CompanySearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CompanyController extends Controller
{
    private const SIMILAR_COMPANIES_LIMIT = 5;

    public function index(Request $request, CompanySearchService $searchService)
    {
        $search   = trim($request->input('q', ''));
        $county   = $request->input('county');
        $industry = $request->input('industry');
        $city     = $request->input('city');

        $isSearching = $search !== '' || $county !== null || $industry !== null || $city !== null;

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
            if ($county !== null && $city === null && $industry === null && $search === '') {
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

        return view('companies.index', compact('tiers', 'counties', 'industries', 'isSearching', 'noExactMatchMessage', 'exactTier'));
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

    public function show(string $slug)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->with(['financials', 'images', 'approvedReviews', 'openingHours', 'socials', 'services', 'certifications', 'faqs'])
            ->firstOrFail();

        $view = $company->is_premium ? 'companies.show-premium' : 'companies.show';

        $similar = $this->similarCompanies($company);

        return view($view, compact('company', 'similar'));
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

