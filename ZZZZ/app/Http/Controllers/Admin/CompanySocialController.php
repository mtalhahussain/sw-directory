<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanySocial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanySocialController extends Controller
{
    private const PLATFORMS = ['facebook', 'instagram', 'linkedin', 'google'];

    public function edit(Company $company): View
    {
        $existing = $company->socials()->get()->keyBy('platform');

        foreach (self::PLATFORMS as $platform) {
            if (! $existing->has($platform)) {
                $existing[$platform] = $company->socials()->create(['platform' => $platform]);
            }
        }

        $socials = self::PLATFORMS;
        $existingSocials = $existing;

        return view('admin.companies.socials.edit', compact('company', 'socials', 'existingSocials'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'urls'           => ['required', 'array'],
            'urls.facebook'  => ['nullable', 'string', 'max:500'],
            'urls.instagram' => ['nullable', 'string', 'max:500'],
            'urls.linkedin'  => ['nullable', 'string', 'max:500'],
            'urls.google'    => ['nullable', 'string', 'max:500'],
        ]);

        foreach (self::PLATFORMS as $platform) {
            CompanySocial::updateOrCreate(
                ['company_id' => $company->id, 'platform' => $platform],
                ['url' => $data['urls'][$platform] ?: null]
            );
        }

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.socials_updated'));
    }
}
