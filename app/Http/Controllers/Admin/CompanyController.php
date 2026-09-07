<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyImage;
use App\Services\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CompanyController extends Controller
{
    // ── Index ────────────────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $query = Company::withTrashed();

        if ($search = $request->input('q')) {
            $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

            if ($isMysql) {
                // company_name (FULLTEXT), organization_number, and city each have their own
                // index, but MySQL can't use any of them once the conditions are OR'd together
                // in one WHERE — that forces a full table scan on every search. Look up matching
                // ids per-column (each hits its own index) and union them instead.
                $ids = DB::table('companies')
                    ->select('id')
                    ->whereRaw('MATCH(company_name) AGAINST (? IN BOOLEAN MODE)', [$search.'*'])
                    ->union(
                        DB::table('companies')->select('id')
                            ->where('organization_number', 'like', "{$search}%")
                    )
                    ->union(
                        DB::table('companies')->select('id')
                            ->where('city', 'like', "{$search}%")
                    )
                    ->pluck('id');

                $query->whereIn('id', $ids);
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('company_name', 'like', "%{$search}%")
                      ->orWhere('organization_number', 'like', "{$search}%")
                      ->orWhere('city', 'like', "{$search}%");
                });
            }
        }

        if ($filter = $request->input('filter')) {
            match ($filter) {
                'active'   => $query->whereNull('deleted_at')->where('status', 'active'),
                'inactive' => $query->whereNull('deleted_at')->where('status', '!=', 'active'),
                'trashed'  => $query->whereNotNull('deleted_at'),
                default    => null,
            };
        } else {
            $query->whereNull('deleted_at');
        }

        foreach (['premium' => 'is_premium', 'badge' => 'premium_badge', 'featured' => 'is_highlighted'] as $param => $column) {
            if ($request->filled($param)) {
                $query->where($column, $request->boolean($param));
            }
        }

        $companies = $query->orderBy('company_name')->paginate(30)->withQueryString();

        // Single aggregate query instead of 4 separate COUNT() scans.
        $row = Company::withTrashed()->selectRaw("
            SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS all_count,
            SUM(CASE WHEN deleted_at IS NULL AND status = 'active' THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN deleted_at IS NULL AND status != 'active' THEN 1 ELSE 0 END) AS inactive_count,
            SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS trashed_count
        ")->first();

        $counts = [
            'all'      => (int) $row->all_count,
            'active'   => (int) $row->active_count,
            'inactive' => (int) $row->inactive_count,
            'trashed'  => (int) $row->trashed_count,
        ];

        return view('admin.companies.index', compact('companies', 'counts'));
    }

    // ── Create ───────────────────────────────────────────────────────────────

    public function create(): View
    {
        return view('admin.companies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCompany($request);

        // Remove phone/website/email if columns don't exist yet (pre-migration safety)
        if (!Schema::hasColumn('companies', 'phone')) {
            unset($validated['phone'], $validated['website_url'], $validated['email']);
        }

        $company   = Company::create($validated);

        $this->handleLogoUpload($request, $company);
        $this->handleHeroUpload($request, $company);
        $this->handleGalleryUpload($request, $company);

        return redirect()->route('admin.companies.show', $company)
                         ->with('success', "Company \"{$company->company_name}\" created.");
    }

    // ── Show ─────────────────────────────────────────────────────────────────

    public function show(Company $company): View
    {
        return view('admin.companies.show', compact('company'));
    }

    // ── Edit ─────────────────────────────────────────────────────────────────

    public function edit(Company $company): View
    {
        return view('admin.companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $validated = $this->validateCompany($request, $company);

        // Remove phone/website/email if columns don't exist yet (pre-migration safety)
        if (!Schema::hasColumn('companies', 'phone')) {
            unset($validated['phone'], $validated['website_url'], $validated['email']);
        }

        $company->update($validated);

        // Remove logo if requested (and no replacement is being uploaded)
        if ($request->boolean('remove_logo') && $company->logo_path && ! $request->hasFile('logo')) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($company->logo_path);
            $company->update(['logo_path' => null]);
        }

        // Remove hero image if requested (and no replacement is being uploaded)
        if ($request->boolean('remove_hero') && ! $request->hasFile('hero')) {
            $hero = $company->images()->where('type', 'hero')->first();
            if ($hero) {
                (new ImageUploadService)->deleteImage($hero);
            }
        }

        $this->handleLogoUpload($request, $company);
        $this->handleHeroUpload($request, $company);
        $this->handleGalleryUpload($request, $company);

        return redirect()->route('admin.companies.show', $company)
                         ->with('success', "Company \"{$company->company_name}\" updated.");
    }

    // ── Delete ───────────────────────────────────────────────────────────────

    public function destroy(Company $company): RedirectResponse
    {
        $company->delete();

        return redirect()->route('admin.companies.index')
                         ->with('success', "Company \"{$company->company_name}\" deleted.");
    }

    // ── Restore soft-deleted ─────────────────────────────────────────────────

    public function restore(int $id): RedirectResponse
    {
        $company = Company::withTrashed()->findOrFail($id);
        $company->restore();

        return redirect()->route('admin.companies.index', ['filter' => 'trashed'])
                         ->with('success', "Company \"{$company->company_name}\" restored.");
    }

    // ── Permanently delete ───────────────────────────────────────────────────

    public function forceDelete(int $id): RedirectResponse
    {
        $company = Company::withTrashed()->findOrFail($id);
        $name    = $company->company_name;
        $company->forceDelete();

        return redirect()->route('admin.companies.index', ['filter' => 'trashed'])
                         ->with('success', "Company \"{$name}\" permanently deleted.");
    }

    // ── Quick-toggle boolean / status fields ─────────────────────────────────

    public function toggle(Request $request, Company $company): RedirectResponse|JsonResponse
    {
        $field = $request->input('field', 'status');

        $boolFields = ['is_premium', 'premium_badge', 'is_highlighted'];

        if (in_array($field, $boolFields, true)) {
            $company->update([$field => ! $company->{$field}]);
            $value = (bool) $company->{$field};
        } else {
            // Default: toggle active/inactive status
            $newStatus = $company->status === 'active' ? 'inactive' : 'active';
            $company->update(['status' => $newStatus]);
            $value = $company->status;
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'field' => $field, 'value' => $value]);
        }

        return back()->with('success', 'Updated.');
    }

    // ── Delete gallery image ─────────────────────────────────────────────────

    public function destroyImage(Request $request, Company $company, CompanyImage $image): RedirectResponse|JsonResponse
    {
        abort_unless($image->company_id === $company->id, 403);
        (new ImageUploadService)->deleteImage($image);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Image removed.');
    }

    // ── Validation ───────────────────────────────────────────────────────────

    private function validateCompany(Request $request, ?Company $company = null): array
    {
        $data = $request->validate([
            // Identity
            'company_name'         => 'required|string|max:255',
            'organization_number'  => 'nullable|string|max:30',
            'legal_form'           => 'nullable|string|max:100',
            'registration_date'    => 'nullable|date',
            'status'               => 'nullable|string|max:50',

            // Premium / display
            'is_premium'           => 'nullable|boolean',
            'premium_badge'        => 'nullable|boolean',
            'is_highlighted'       => 'nullable|boolean',
            'priority_order'       => 'nullable|integer|min:0|max:9999',
            'google_place_id'      => 'nullable|string|max:255',

            // Content
            'description'          => 'nullable|string|max:1000',
            'extended_description' => 'nullable|string',

            // Address
            'street_address'       => 'nullable|string|max:255',
            'postal_code'          => 'nullable|string|max:15',
            'city'                 => 'nullable|string|max:100',
            'county'               => 'nullable|string|max:100',
            'registered_address'   => 'nullable|string|max:500',
            'phone'                => 'nullable|string|max:50',
            'website_url'          => 'nullable|url|max:500',
            'email'                => 'nullable|email|max:255',

            // Industry
            'sni_code'             => 'nullable|string|max:20',
            'sni_description'      => 'nullable|string|max:500',
            'industry_classification' => 'nullable|string|max:255',
            'industry_description' => 'nullable|string',
            'business_activity'    => 'nullable|string',
            'client_types'         => 'nullable|string|max:500',
            'service_areas'        => 'nullable|string|max:1000',

            // Management
            'management_roles'     => 'nullable|string',
            'board_members'        => 'nullable|string',
            'ceo'                  => 'nullable|string|max:255',
            'company_signatories'  => 'nullable|string',
            'auditors'             => 'nullable|string|max:255',

            // Media uploads — 'image' verifies the file content is actually
            // a decodable image (blocks renamed/spoofed non-image files),
            // 'mimes' restricts which image formats are accepted.
            'logo'                 => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:4096',
            'gallery.*'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'hero'                 => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        // Normalise checkboxes (unchecked = not present in POST → treat as false)
        foreach (['is_premium', 'premium_badge', 'is_highlighted'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function handleLogoUpload(Request $request, Company $company): void
    {
        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $path = (new ImageUploadService)->storeLogo($request->file('logo'), $company);
            $company->update(['logo_path' => $path]);
        }
    }

    private function handleGalleryUpload(Request $request, Company $company): void
    {
        if ($request->hasFile('gallery')) {
            $existing = $company->images()->max('sort_order') ?? -1;
            (new ImageUploadService)->storeGalleryImages(
                $request->file('gallery'),
                $company,
                $existing + 1
            );
        }
    }

    private function handleHeroUpload(Request $request, Company $company): void
    {
        if ($request->hasFile('hero') && $request->file('hero')->isValid()) {
            (new ImageUploadService)->storeHeroImage($request->file('hero'), $company);
        }
    }
}
