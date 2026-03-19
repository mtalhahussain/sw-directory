<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $search   = trim($request->input('q', ''));
        $county   = $request->input('county');
        $industry = $request->input('industry');

        $isSearching = $search !== '' || $county !== null || $industry !== null;

        // Cache dropdown data — scans 575K rows, changes only on import
        $counties = Cache::remember('companies:counties', 3600, fn() =>
            Company::active()->distinct()->orderBy('county')->pluck('county')->filter()->values()
        );

        $industries = Cache::remember('companies:industries', 3600, fn() =>
            Company::active()->distinct()->orderBy('industry_classification')
                   ->pluck('industry_classification', 'sni_code')->filter()
        );

        // Landing page stats (cached)
        $stats = Cache::remember('companies:stats', 3600, fn() => [
            'total'    => Company::active()->count(),
            'counties' => Company::active()->distinct()->whereNotNull('county')->count('county'),
            'with_fin' => \App\Models\CompanyFinancial::distinct()->count('company_id'),
        ]);

        $companies = null;

        if ($isSearching) {
            $query = Company::active();

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    // Detect org-number pattern: only digits, dashes, spaces
                    if (preg_match('/^[\d\s\-]{5,15}$/', $search)) {
                        // Exact / prefix lookup — uses the organization_number B-tree index
                        $plain = preg_replace('/[\s\-]/', '', $search);
                        $q->where('organization_number', 'like', $search . '%')
                          ->orWhere('organization_number', 'like', $plain . '%');
                    } else {
                        // Build a safe FULLTEXT boolean-mode query: "+word1* +word2* ..."
                        $words    = preg_split('/\s+/', $search);
                        $safeTerm = implode(' ', array_map(
                            fn($w) => '+' . preg_replace('/[+\-><()*~"@]+/', '', $w) . '*',
                            array_filter($words)
                        ));
                        // FULLTEXT on company_name only — OR conditions kill the index
                        $q->whereRaw('MATCH(company_name) AGAINST(? IN BOOLEAN MODE)', [$safeTerm]);
                    }
                });
            }

            if ($county) {
                $query->where('county', $county);
            }

            if ($industry) {
                $query->where('sni_code', $industry);
            }

            $companies = $query->prioritised()->paginate(20)->withQueryString();
        }

        return view('companies.index', compact('companies', 'counties', 'industries', 'stats', 'isSearching'));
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

            $firstWord = $words[0] ?? '';
            if (preg_match('/^\d/', $firstWord)) {
                // Name starts with digit — FULLTEXT skips numeric tokens, use LIKE
                $query->where('company_name', 'like', $q . '%');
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
            ->with(['financials', 'images'])
            ->firstOrFail();

        return view('companies.show', compact('company'));
    }
}

