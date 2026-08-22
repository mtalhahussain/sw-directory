<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyServiceController extends Controller
{
    public function create(Company $company): View
    {
        return view('admin.companies.services.create', compact('company'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validateService($request);
        $data['company_id'] = $company->id;

        CompanyService::create($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.service_created'));
    }

    public function edit(Company $company, CompanyService $service): View
    {
        abort_if($service->company_id !== $company->id, 404);

        return view('admin.companies.services.edit', compact('company', 'service'));
    }

    public function update(Request $request, Company $company, CompanyService $service): RedirectResponse
    {
        abort_if($service->company_id !== $company->id, 404);

        $service->update($this->validateService($request));

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.service_updated'));
    }

    public function destroy(Company $company, CompanyService $service): RedirectResponse
    {
        abort_if($service->company_id !== $company->id, 404);

        $service->delete();

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.service_deleted'));
    }

    private function validateService(Request $request): array
    {
        return $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
