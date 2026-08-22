<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyFinancial;
use Illuminate\Http\Request;

class CompanyFinancialController extends Controller
{
    public function create(Company $company)
    {
        return view('admin.companies.financials.create', compact('company'));
    }

    public function store(Request $request, Company $company)
    {
        $data = $request->validate([
            'period_start'             => ['required', 'date'],
            'period_end'               => ['nullable', 'date', 'after_or_equal:period_start'],
            'net_revenue'              => ['nullable', 'integer'],
            'gross_profit'             => ['nullable', 'integer'],
            'operating_profit'         => ['nullable', 'integer'],
            'profit_before_tax'        => ['nullable', 'integer'],
            'net_profit'               => ['nullable', 'integer'],
            'total_assets'             => ['nullable', 'integer'],
            'total_equity'             => ['nullable', 'integer'],
            'total_liabilities'        => ['nullable', 'integer'],
            'current_assets'           => ['nullable', 'integer'],
            'non_current_assets'       => ['nullable', 'integer'],
            'current_liabilities'      => ['nullable', 'integer'],
            'non_current_liabilities'  => ['nullable', 'integer'],
            'number_of_employees'      => ['nullable', 'integer', 'min:0'],
            'return_on_equity'         => ['nullable', 'numeric'],
            'profit_margin'            => ['nullable', 'numeric'],
            'equity_ratio'             => ['nullable', 'numeric'],
            'data_source'              => ['nullable', 'string', 'max:100'],
            'reported_date'            => ['nullable', 'date'],
        ]);

        $data['company_id'] = $company->id;
        CompanyFinancial::create($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.fin_created'));
    }

    public function edit(Company $company, CompanyFinancial $financial)
    {
        abort_if($financial->company_id !== $company->id, 404);
        return view('admin.companies.financials.edit', compact('company', 'financial'));
    }

    public function update(Request $request, Company $company, CompanyFinancial $financial)
    {
        abort_if($financial->company_id !== $company->id, 404);

        $data = $request->validate([
            'period_start'             => ['required', 'date'],
            'period_end'               => ['nullable', 'date', 'after_or_equal:period_start'],
            'net_revenue'              => ['nullable', 'integer'],
            'gross_profit'             => ['nullable', 'integer'],
            'operating_profit'         => ['nullable', 'integer'],
            'profit_before_tax'        => ['nullable', 'integer'],
            'net_profit'               => ['nullable', 'integer'],
            'total_assets'             => ['nullable', 'integer'],
            'total_equity'             => ['nullable', 'integer'],
            'total_liabilities'        => ['nullable', 'integer'],
            'current_assets'           => ['nullable', 'integer'],
            'non_current_assets'       => ['nullable', 'integer'],
            'current_liabilities'      => ['nullable', 'integer'],
            'non_current_liabilities'  => ['nullable', 'integer'],
            'number_of_employees'      => ['nullable', 'integer', 'min:0'],
            'return_on_equity'         => ['nullable', 'numeric'],
            'profit_margin'            => ['nullable', 'numeric'],
            'equity_ratio'             => ['nullable', 'numeric'],
            'data_source'              => ['nullable', 'string', 'max:100'],
            'reported_date'            => ['nullable', 'date'],
        ]);

        $financial->update($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.fin_updated'));
    }

    public function destroy(Company $company, CompanyFinancial $financial)
    {
        abort_if($financial->company_id !== $company->id, 404);
        $financial->delete();

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.fin_deleted'));
    }
}
