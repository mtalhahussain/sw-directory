<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyOpeningHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyOpeningHourController extends Controller
{
    public function edit(Company $company): View
    {
        $existing = $company->openingHours()->get()->keyBy('day_of_week');

        for ($day = 0; $day < 7; $day++) {
            if (! $existing->has($day)) {
                $existing[$day] = $company->openingHours()->create([
                    'day_of_week' => $day,
                    'is_closed'   => true,
                ]);
            }
        }

        $openingHours = $existing->sortKeys();

        return view('admin.companies.opening-hours.edit', compact('company', 'openingHours'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'days'                    => ['required', 'array', 'size:7'],
            'days.*.is_closed'        => ['nullable', 'boolean'],
            'days.*.open_time'        => ['nullable', 'date_format:H:i'],
            'days.*.close_time'       => ['nullable', 'date_format:H:i', 'after:days.*.open_time'],
        ]);

        foreach ($data['days'] as $dayOfWeek => $day) {
            $isClosed = (bool) ($day['is_closed'] ?? false);

            CompanyOpeningHour::updateOrCreate(
                ['company_id' => $company->id, 'day_of_week' => (int) $dayOfWeek],
                [
                    'is_closed'  => $isClosed,
                    'open_time'  => $isClosed ? null : ($day['open_time'] ?? null),
                    'close_time' => $isClosed ? null : ($day['close_time'] ?? null),
                ]
            );
        }

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.hours_updated'));
    }
}
