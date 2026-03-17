<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $query = Company::active();

        // Search
        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('organization_number', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('industry_classification', 'like', "%{$search}%");
            });
        }

        // Filters
        if ($county = $request->input('county')) {
            $query->where('county', $county);
        }

        if ($industry = $request->input('industry')) {
            $query->where('sni_code', $industry);
        }

        $companies = $query->prioritised()->paginate(20)->withQueryString();

        $counties   = Company::active()->distinct()->orderBy('county')->pluck('county')->filter();
        $industries = Company::active()->distinct()->orderBy('industry_classification')
                             ->pluck('industry_classification', 'sni_code')->filter();

        return view('companies.index', compact('companies', 'counties', 'industries'));
    }

    public function show(string $slug)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('companies.show', compact('company'));
    }
}
