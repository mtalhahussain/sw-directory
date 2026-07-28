<?php

namespace App\Http\Controllers;

use App\Mail\CompanyLeadReceived;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class LeadController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $company = Company::active()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'contact' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $lead = $company->leads()->create($data);

        if ($company->email) {
            Mail::to($company->email)->send(new CompanyLeadReceived($lead));
        }

        return redirect()->route('companies.show', $company->slug)
            ->with('lead_success', 'Tack! Vi har tagit emot din förfrågan och återkommer så snart vi kan.');
    }
}
