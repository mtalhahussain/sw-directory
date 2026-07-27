<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $company = Company::active()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:255'],
            'rating'      => ['required', 'integer', 'min:1', 'max:5'],
            'comment'     => ['required', 'string', 'max:2000'],
        ]);

        $company->reviews()->create([
            'author_name' => $data['author_name'],
            'rating'      => $data['rating'],
            'comment'     => $data['comment'],
            'is_approved' => false,
        ]);

        return redirect()->route('companies.show', $company->slug)
            ->with('success', 'Tack! Din recension väntar på godkännande.');
    }
}
