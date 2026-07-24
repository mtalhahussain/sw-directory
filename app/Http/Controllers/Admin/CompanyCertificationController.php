<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCertification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyCertificationController extends Controller
{
    public function create(Company $company): View
    {
        return view('admin.companies.certifications.create', compact('company'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validateCertification($request);
        $data['company_id'] = $company->id;

        CompanyCertification::create($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.cert_created'));
    }

    public function edit(Company $company, CompanyCertification $certification): View
    {
        abort_if($certification->company_id !== $company->id, 404);

        return view('admin.companies.certifications.edit', compact('company', 'certification'));
    }

    public function update(Request $request, Company $company, CompanyCertification $certification): RedirectResponse
    {
        abort_if($certification->company_id !== $company->id, 404);

        $certification->update($this->validateCertification($request));

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.cert_updated'));
    }

    public function destroy(Company $company, CompanyCertification $certification): RedirectResponse
    {
        abort_if($certification->company_id !== $company->id, 404);

        $certification->delete();

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.cert_deleted'));
    }

    private function validateCertification(Request $request): array
    {
        return $request->validate([
            'title'      => ['required', 'string', 'max:255'],
            'icon'       => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
