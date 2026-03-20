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
                        $words = preg_split('/\s+/', $search);
                        // MySQL FULLTEXT ignores tokens shorter than innodb_ft_min_token_size (default 3).
                        // Names like "S.B Kungsbacka AB" have short tokens (S, B, AB) that never get
                        // indexed, causing zero results. Fall back to LIKE when any word is ≤ 2 chars.
                        $hasShortWord = collect($words)->contains(fn($w) => mb_strlen($w) <= 2);

                        if ($hasShortWord) {
                            $q->where('company_name', 'like', '%' . $search . '%');
                        } else {
                            // Build a safe FULLTEXT boolean-mode query: "+word1* +word2* ..."
                            $safeTerm = implode(' ', array_map(
                                fn($w) => '+' . preg_replace('/[+\-><()*~"@]+/', '', $w) . '*',
                                array_filter($words)
                            ));
                            // FULLTEXT on company_name only — OR conditions kill the index
                            $q->whereRaw('MATCH(company_name) AGAINST(? IN BOOLEAN MODE)', [$safeTerm]);
                        }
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

        return view('companies.index', compact('companies', 'counties', 'industries', 'isSearching'));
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
            ->with(['financials', 'images'])
            ->firstOrFail();

        return view('companies.show', compact('company'));
    }
}

