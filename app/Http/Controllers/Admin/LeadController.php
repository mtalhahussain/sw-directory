<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(): View
    {
        $leads = CompanyLead::with('company')->latest()->paginate(30)->withQueryString();

        return view('admin.leads.index', compact('leads'));
    }

    public function destroy(CompanyLead $lead): RedirectResponse
    {
        $lead->delete();

        return back()->with('success', __('admin.lead_deleted'));
    }
}
