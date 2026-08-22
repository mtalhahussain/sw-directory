<?php

namespace App\Http\Controllers;

use App\Mail\CompanyLeadReceived;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LeadController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $company = Company::active()->where('slug', $slug)->firstOrFail();

        abort_unless($company->is_premium, 404);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'contact' => ['required', 'email:rfc', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $lead = $company->leads()->create($data);

        if ($company->email) {
            try {
                Mail::to($company->email)->send(new CompanyLeadReceived($lead));
            } catch (Throwable $e) {
                // The lead is already saved above — a mail delivery failure shouldn't
                // turn into a 500 for the visitor. Log it so it can be investigated.
                Log::warning('Failed to send CompanyLeadReceived email', [
                    'lead_id' => $lead->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('companies.show', $company->slug)
            ->with('lead_success', __('companies.lead_success'));
    }
}
