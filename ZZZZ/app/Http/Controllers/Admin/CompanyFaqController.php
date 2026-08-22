<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyFaq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyFaqController extends Controller
{
    public function create(Company $company): View
    {
        return view('admin.companies.faqs.create', compact('company'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validateFaq($request);
        $data['company_id'] = $company->id;

        CompanyFaq::create($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.faq_created'));
    }

    public function edit(Company $company, CompanyFaq $faq): View
    {
        abort_if($faq->company_id !== $company->id, 404);

        return view('admin.companies.faqs.edit', compact('company', 'faq'));
    }

    public function update(Request $request, Company $company, CompanyFaq $faq): RedirectResponse
    {
        abort_if($faq->company_id !== $company->id, 404);

        $faq->update($this->validateFaq($request));

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.faq_updated'));
    }

    public function destroy(Company $company, CompanyFaq $faq): RedirectResponse
    {
        abort_if($faq->company_id !== $company->id, 404);

        $faq->delete();

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.faq_deleted'));
    }

    private function validateFaq(Request $request): array
    {
        return $request->validate([
            'question'   => ['required', 'string', 'max:255'],
            'answer'     => ['required', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
