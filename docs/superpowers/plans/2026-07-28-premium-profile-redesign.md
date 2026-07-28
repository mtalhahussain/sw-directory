# Premium Profile Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give Premium companies a distinct, rich "mini-website" public profile page (hero image, CTA buttons, opening hours, socials, services, certifications, reviews, FAQ, a simple map, and a new lead-capture form with direct email delivery) per `docs/superpowers/specs/2026-07-28-premium-profile-redesign-design.md`. The free/basic profile page is untouched.

**Architecture:** A new `resources/views/companies/show-premium.blade.php` template, selected by `CompanyController::show` based on `$company->is_premium`. Reuses all six content-type models from the Admin Panel Additions sub-project (`CompanyOpeningHour`, `CompanySocial`, `CompanyService`, `CompanyCertification`, `CompanyReview`, `CompanyFaq`) — no new models for those. One genuinely new feature: `CompanyLead` (public submission + email + admin view). Hero image reuses the existing `CompanyImage` model with a new `type='hero'` value.

**Tech Stack:** Laravel 12, Bootstrap 5 (existing convention), PHPUnit + SQLite (tests), bilingual `lang/en/*` + `lang/sv/*`, Google Maps Embed API (iframe only).

---

### Task 1: `CompanyLead` model, migration, factory

**Files:**
- Create: `database/migrations/2026_07_28_000001_create_company_leads_table.php`
- Create: `app/Models/CompanyLead.php`
- Create: `database/factories/CompanyLeadFactory.php`
- Modify: `app/Models/Company.php`
- Test: `tests/Feature/CompanyLeadRelationTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CompanyLeadRelationTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyLeadRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_has_leads_relation(): void
    {
        $company = Company::factory()->create();

        $company->leads()->create([
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $company->refresh();

        $this->assertCount(1, $company->leads);
        $this->assertEquals('Anna Svensson', $company->leads->first()->name);
    }

    public function test_lead_factory_creates_valid_record(): void
    {
        $this->assertNotNull(\App\Models\CompanyLead::factory()->create());
    }
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=CompanyLeadRelationTest`
Expected: FAIL — `leads()` doesn't exist, `CompanyLead` doesn't exist.

- [ ] **Step 3: Create the migration**

Create `database/migrations/2026_07_28_000001_create_company_leads_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact');
            $table->text('message');
            $table->timestamps();

            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_leads');
    }
};
```

- [ ] **Step 4: Create the model**

Create `app/Models/CompanyLead.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyLead extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'name', 'contact', 'message'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
```

- [ ] **Step 5: Add the relation to `Company`**

In `app/Models/Company.php`, add this relation method near the other content-type relations (`openingHours()`, `socials()`, etc.):
```php
    public function leads()
    {
        return $this->hasMany(CompanyLead::class);
    }
```

- [ ] **Step 6: Create the factory**

Create `database/factories/CompanyLeadFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyLead>
 */
class CompanyLeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name'       => fake()->name(),
            'contact'    => fake()->boolean() ? fake()->phoneNumber() : fake()->safeEmail(),
            'message'    => fake()->paragraph(),
        ];
    }
}
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=CompanyLeadRelationTest`
Expected: PASS (2 tests).

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_07_28_000001_create_company_leads_table.php \
        app/Models/CompanyLead.php database/factories/CompanyLeadFactory.php \
        app/Models/Company.php tests/Feature/CompanyLeadRelationTest.php
git commit -m "feat: add CompanyLead model, migration, and factory"
```

---

### Task 2: Public lead submission + email notification

**Files:**
- Create: `app/Http/Controllers/LeadController.php` (public namespace)
- Create: `app/Mail/CompanyLeadReceived.php`
- Create: `resources/views/emails/company-lead-received.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PublicLeadSubmissionTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PublicLeadSubmissionTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Mail\CompanyLeadReceived;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicLeadSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_submit_a_lead(): void
    {
        $company = Company::factory()->create(['email' => 'kontakt@example.se']);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', [
            'company_id' => $company->id,
            'name'       => 'Anna Svensson',
            'contact'    => '070-1234567',
        ]);
    }

    public function test_email_is_sent_to_company_when_email_is_set(): void
    {
        Mail::fake();

        $company = Company::factory()->create(['email' => 'kontakt@example.se']);

        $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        Mail::assertSent(CompanyLeadReceived::class, function (CompanyLeadReceived $mail) use ($company) {
            return $mail->hasTo($company->email);
        });
    }

    public function test_no_email_is_sent_but_lead_is_still_saved_when_company_has_no_email(): void
    {
        Mail::fake();

        $company = Company::factory()->create(['email' => null]);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', ['company_id' => $company->id]);
        Mail::assertNothingSent();
    }

    public function test_lead_requires_name_contact_and_message(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.leads.store', $company->slug), []);

        $response->assertSessionHasErrors(['name', 'contact', 'message']);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=PublicLeadSubmissionTest`
Expected: FAIL — route/controller/mailable don't exist yet.

- [ ] **Step 3: Create the Mailable**

Create `app/Mail/CompanyLeadReceived.php`:
```php
<?php

namespace App\Mail;

use App\Models\CompanyLead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CompanyLeadReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CompanyLead $lead)
    {
    }

    public function build(): self
    {
        return $this->subject('Ny förfrågan via Företagskatalogen')
            ->view('emails.company-lead-received');
    }
}
```

- [ ] **Step 4: Create the email view**

Create `resources/views/emails/company-lead-received.blade.php`:
```blade
<!DOCTYPE html>
<html>
<body style="font-family: 'Segoe UI', system-ui, sans-serif; color:#212529; max-width:600px; margin:0 auto;">
    <h2 style="color:#005B9A;">Ny förfrågan via Företagskatalogen</h2>
    <p>Du har fått en ny förfrågan från <strong>{{ $lead->name }}</strong>.</p>
    <p><strong>Kontakt:</strong> {{ $lead->contact }}</p>
    <p><strong>Meddelande:</strong></p>
    <p style="white-space: pre-line;">{{ $lead->message }}</p>
    <hr style="border:none;border-top:1px solid #dee2e6;margin:24px 0;">
    <p style="font-size:12px;color:#6c757d;">
        Detta meddelande skickades automatiskt via ditt företags profil på Företagskatalogen.
    </p>
</body>
</html>
```

- [ ] **Step 5: Create the controller**

Create `app/Http/Controllers/LeadController.php`:
```php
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
```

- [ ] **Step 6: Add the route**

In `routes/web.php`, add the import near the other public controller imports:
```php
use App\Http\Controllers\LeadController;
```

Add the route right after the existing review-submission route:
```php
Route::post('/foretag/{slug}/leads', [LeadController::class, 'store'])
    ->name('companies.leads.store')
    ->middleware('throttle:5,1');
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=PublicLeadSubmissionTest`
Expected: PASS (4 tests).

- [ ] **Step 8: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `Tests\Feature\ExampleTest` failure.

- [ ] **Step 9: Commit**

```bash
git add app/Http/Controllers/LeadController.php app/Mail/CompanyLeadReceived.php \
        resources/views/emails/company-lead-received.blade.php routes/web.php \
        tests/Feature/PublicLeadSubmissionTest.php
git commit -m "feat: add public lead submission with email notification to company"
```

---

### Task 3: Admin leads view

**Files:**
- Create: `app/Http/Controllers/Admin/LeadController.php`
- Create: `resources/views/admin/leads/index.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/admin.blade.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`, `lang/en/layout.php`, `lang/sv/layout.php`
- Test: `tests/Feature/Admin/LeadControllerTest.php`

Mirrors the existing `Admin\ReviewController` (top-level, spans all companies) but simpler — no approve/reject workflow, just a list and a delete action.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/LeadControllerTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_leads_index(): void
    {
        $this->get(route('admin.leads.index'))->assertRedirect(route('admin.login'));
    }

    public function test_index_lists_submitted_leads(): void
    {
        $company = Company::factory()->create(['company_name' => 'Sanitet Sverige AB']);
        CompanyLead::factory()->create(['company_id' => $company->id, 'name' => 'Anna Svensson']);

        $response = $this->actingAs($this->admin())->get(route('admin.leads.index'));

        $response->assertOk();
        $response->assertSee('Sanitet Sverige AB');
        $response->assertSee('Anna Svensson');
    }

    public function test_admin_can_delete_a_lead(): void
    {
        $company = Company::factory()->create();
        $lead = CompanyLead::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin())->delete(route('admin.leads.destroy', $lead));

        $response->assertRedirect();
        $this->assertDatabaseMissing('company_leads', ['id' => $lead->id]);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=LeadControllerTest`
Expected: FAIL.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/Admin/LeadController.php`:
```php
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
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, there is already a naming collision precedent: `Admin\ReviewController` is aliased as `AdminReviewController` because a plain (public) `ReviewController` also exists. The same situation now applies to `LeadController` (public, added in Task 2) and this new `Admin\LeadController`. Add the import aliased:
```php
use App\Http\Controllers\Admin\LeadController as AdminLeadController;
```
Add the routes inside the protected admin group, after the reviews-moderation routes:
```php
        // Leads (top-level, spans all companies)
        Route::get('/leads',           [AdminLeadController::class, 'index'])->name('leads.index');
        Route::delete('/leads/{lead}', [AdminLeadController::class, 'destroy'])->name('leads.destroy');
```

- [ ] **Step 5: Add translation keys**

`lang/en/admin.php`:
```php
    'leads_title'        => 'Leads',
    'lead_deleted'       => 'Lead deleted.',
    'leads_col_company'  => 'Company',
    'leads_col_name'     => 'Name',
    'leads_col_contact'  => 'Contact',
    'leads_col_message'  => 'Message',
    'leads_col_date'     => 'Date',
    'leads_empty'        => 'No leads submitted yet.',
    'leads_confirm_delete' => 'Delete this lead?',
```
`lang/sv/admin.php`:
```php
    'leads_title'        => 'Förfrågningar',
    'lead_deleted'       => 'Förfrågan borttagen.',
    'leads_col_company'  => 'Företag',
    'leads_col_name'     => 'Namn',
    'leads_col_contact'  => 'Kontakt',
    'leads_col_message'  => 'Meddelande',
    'leads_col_date'     => 'Datum',
    'leads_empty'        => 'Inga förfrågningar ännu.',
    'leads_confirm_delete' => 'Ta bort denna förfrågan?',
```
(Read both files first to confirm no key collisions before inserting — there shouldn't be any.)

`lang/en/layout.php`, add near `admin_reviews`:
```php
    'admin_leads'        => 'Leads',
```
`lang/sv/layout.php`:
```php
    'admin_leads'        => 'Förfrågningar',
```

- [ ] **Step 6: Create the view**

Create `resources/views/admin/leads/index.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.leads_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0">{{ __('admin.leads_title') }}</h5>
</div>

<div class="card border-0 shadow-sm">
    @if($leads->count())
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.leads_col_company') }}</th>
                    <th>{{ __('admin.leads_col_name') }}</th>
                    <th>{{ __('admin.leads_col_contact') }}</th>
                    <th>{{ __('admin.leads_col_message') }}</th>
                    <th>{{ __('admin.leads_col_date') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($leads as $lead)
                <tr>
                    <td>{{ $lead->company->company_name }}</td>
                    <td>{{ $lead->name }}</td>
                    <td>{{ $lead->contact }}</td>
                    <td class="text-truncate" style="max-width:300px;">{{ $lead->message }}</td>
                    <td class="small text-muted">{{ $lead->created_at->format('Y-m-d') }}</td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" class="d-inline"
                              data-confirm="{{ __('admin.leads_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $leads->links() }}</div>
    @else
    <div class="card-body text-muted text-center py-5">
        <i class="bi bi-inbox fs-3 d-block mb-2 opacity-25"></i>
        {{ __('admin.leads_empty') }}
    </div>
    @endif
</div>
@endsection
```

- [ ] **Step 7: Add the nav link**

In `resources/views/layouts/admin.blade.php`, add a nav link right after the existing reviews link:
```blade
        <a href="{{ route('admin.leads.index') }}"
           class="nav-link @if(request()->routeIs('admin.leads.*')) active @endif">
            <i class="bi bi-inbox me-2"></i>{{ __('layout.admin_leads') }}
        </a>
```

- [ ] **Step 8: Run test to verify it passes**

Run: `php artisan test --filter=LeadControllerTest`
Expected: PASS (3 tests).

- [ ] **Step 9: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 10: Commit**

```bash
git add app/Http/Controllers/Admin/LeadController.php resources/views/admin/leads/ \
        routes/web.php resources/views/layouts/admin.blade.php \
        lang/en/admin.php lang/sv/admin.php lang/en/layout.php lang/sv/layout.php \
        tests/Feature/Admin/LeadControllerTest.php
git commit -m "feat: add admin leads view"
```

---

### Task 4: Hero image admin upload

**Files:**
- Modify: `app/Services/ImageUploadService.php`
- Modify: `app/Http/Controllers/Admin/CompanyController.php`
- Modify: `resources/views/admin/companies/_form.blade.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`
- Test: `tests/Feature/Admin/CompanyHeroImageUploadTest.php`

Reuses the existing `CompanyImage` model with a new `type='hero'` value — no migration needed (`type` is a plain unconstrained `string(50)` column). A company has at most one hero image (upsert semantics), unlike gallery images which are a list.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanyHeroImageUploadTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyHeroImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_uploading_a_hero_image_creates_a_company_image_with_hero_type(): void
    {
        Storage::fake('public');

        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.update', $company),
            array_merge($this->minimalCompanyData($company), [
                'hero' => UploadedFile::fake()->image('hero.jpg'),
            ])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_images', [
            'company_id' => $company->id,
            'type'       => 'hero',
        ]);
    }

    public function test_reuploading_a_hero_image_replaces_rather_than_duplicates(): void
    {
        Storage::fake('public');

        $company = Company::factory()->create();

        $this->actingAs($this->admin())->put(
            route('admin.companies.update', $company),
            array_merge($this->minimalCompanyData($company), [
                'hero' => UploadedFile::fake()->image('hero1.jpg'),
            ])
        );

        $this->actingAs($this->admin())->put(
            route('admin.companies.update', $company),
            array_merge($this->minimalCompanyData($company), [
                'hero' => UploadedFile::fake()->image('hero2.jpg'),
            ])
        );

        $this->assertEquals(1, CompanyImage::where('company_id', $company->id)->where('type', 'hero')->count());
    }

    private function minimalCompanyData(Company $company): array
    {
        return [
            'company_name' => $company->company_name,
        ];
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanyHeroImageUploadTest`
Expected: FAIL — no `hero` field is handled yet, so no `company_images` row with `type='hero'` gets created.

- [ ] **Step 3: Add `storeHeroImage` to `ImageUploadService`**

In `app/Services/ImageUploadService.php`, add a new constant near `LOGO_DIR`/`GALLERY_DIR`:
```php
    private const HERO_DIR = 'hero';
```
Add this method (near `storeGalleryImages`):
```php
    /**
     * Store (or replace) a company's single hero image.
     */
    public function storeHeroImage(UploadedFile $file, Company $company): CompanyImage
    {
        $existing = $company->images()->where('type', 'hero')->first();

        if ($existing) {
            Storage::disk(self::DISK)->delete($existing->image_path);
        }

        $filename = self::HERO_DIR . '/' . $company->id . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();

        Storage::disk(self::DISK)->putFileAs('', $file, $filename);

        return $company->images()->updateOrCreate(
            ['type' => 'hero'],
            ['image_path' => $filename, 'sort_order' => 0, 'is_visible' => true]
        );
    }
```
Add `use App\Models\CompanyImage;` to the top of the file if not already imported (it already is, per the existing `deleteImage(CompanyImage $image)` method signature).

- [ ] **Step 4: Wire it into the admin controller**

In `app/Http/Controllers/Admin/CompanyController.php`, add `'hero' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',` to `validateCompany()`'s validation array, right after the existing `'gallery.*'` rule:
```php
            'logo'                 => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:4096',
            'gallery.*'            => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
            'hero'                 => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
```

Add a private helper method next to `handleGalleryUpload`:
```php
    private function handleHeroUpload(Request $request, Company $company): void
    {
        if ($request->hasFile('hero') && $request->file('hero')->isValid()) {
            (new ImageUploadService)->storeHeroImage($request->file('hero'), $company);
        }
    }
```

Add a `remove_hero` handling block and the `handleHeroUpload` call in `update()`, right after the existing `remove_logo` block:
```php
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
```
(This replaces the existing `$this->handleLogoUpload($request, $company); $this->handleGalleryUpload($request, $company);` pair in `update()` — add the hero call in between them. Also add `$this->handleHeroUpload($request, $company);` to `store()` alongside its existing `handleLogoUpload`/`handleGalleryUpload` calls, in the same position.)

- [ ] **Step 5: Add the form field**

In `resources/views/admin/companies/_form.blade.php`, add a new "Hero image" card right after the existing "Logo upload" card and before "Gallery upload":
```blade
    {{-- ── Hero image upload ────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-image-fill me-2 text-primary"></i>{{ __('admin.form_hero_section') }}
        </div>
        <div class="card-body">
            @php $existingHero = $isEdit ? $company->images->firstWhere('type', 'hero') : null; @endphp
            <div class="row g-3 align-items-start">
                @if($existingHero)
                <div class="col-auto">
                    <img src="{{ asset('storage/'.$existingHero->image_path) }}"
                         alt="{{ __('admin.form_current_hero') }}" class="rounded border"
                         style="width:160px;height:90px;object-fit:cover;">
                    <div class="mt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_hero" id="remove_hero" value="1">
                            <label class="form-check-label small text-danger" for="remove_hero">{{ __('admin.form_remove_hero') }}</label>
                        </div>
                    </div>
                </div>
                @endif
                <div class="col-md-6">
                    <label class="form-label small fw-medium">
                        {{ $existingHero ? __('admin.form_replace_hero') : __('admin.form_upload_hero') }}
                    </label>
                    <input type="file" name="hero" id="hero"
                           class="form-control @error('hero') is-invalid @enderror"
                           accept="image/jpeg,image/png,image/webp">
                    @error('hero')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ __('admin.form_hero_hint') }}</div>
                </div>
            </div>
        </div>
    </div>

```

- [ ] **Step 6: Add translation keys**

`lang/en/admin.php`:
```php
    'form_hero_section'  => 'Hero Image',
    'form_current_hero'  => 'Current hero image',
    'form_remove_hero'   => 'Remove hero image',
    'form_replace_hero'  => 'Replace hero image',
    'form_upload_hero'   => 'Upload hero image',
    'form_hero_hint'     => 'JPEG, PNG or WebP. Max 4 MB. Shown as the banner on the Premium profile page.',
```
`lang/sv/admin.php`:
```php
    'form_hero_section'  => 'Hero-bild',
    'form_current_hero'  => 'Nuvarande hero-bild',
    'form_remove_hero'   => 'Ta bort hero-bild',
    'form_replace_hero'  => 'Ersätt hero-bild',
    'form_upload_hero'   => 'Ladda upp hero-bild',
    'form_hero_hint'     => 'JPEG, PNG eller WebP. Max 4 MB. Visas som banner på Premium-profilsidan.',
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=CompanyHeroImageUploadTest`
Expected: PASS (2 tests).

- [ ] **Step 8: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 9: Commit**

```bash
git add app/Services/ImageUploadService.php app/Http/Controllers/Admin/CompanyController.php \
        resources/views/admin/companies/_form.blade.php lang/en/admin.php lang/sv/admin.php \
        tests/Feature/Admin/CompanyHeroImageUploadTest.php
git commit -m "feat: add hero image upload to admin company form"
```

---

### Task 5: Extract shared reviews/gallery partials (refactor, no behavior change)

**Files:**
- Create: `resources/views/companies/partials/_reviews.blade.php`
- Create: `resources/views/companies/partials/_gallery.blade.php`
- Modify: `resources/views/companies/show.blade.php`
- Test: `tests/Feature/CompanyShowPagePartialsTest.php`

Pure extraction, zero behavior change — needed so the Premium template (Task 6-8) can reuse the exact same reviews and gallery markup instead of duplicating it. This task adds a regression test first (since there isn't one covering the free show page's gallery/review rendering directly today), confirms it passes against the *current* inline markup, then refactors and re-confirms.

- [ ] **Step 1: Write the regression test against current behavior**

Create `tests/Feature/CompanyShowPagePartialsTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyShowPagePartialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_page_renders_gallery_image_and_approved_review(): void
    {
        $company = Company::factory()->create();

        // No CompanyImage factory exists in this codebase — create the row directly,
        // matching how CompanyImage rows are created elsewhere without a factory.
        $company->images()->create([
            'image_path' => 'gallery/test-image.jpg',
            'caption'    => 'Vårt team i aktion',
            'type'       => 'gallery',
            'sort_order' => 0,
            'is_visible' => true,
        ]);

        CompanyReview::factory()->approved()->create([
            'company_id'  => $company->id,
            'author_name' => 'Johan E.',
            'comment'     => 'Snabb service och väldigt professionellt bemötande.',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Vårt team i aktion');
        $response->assertSee('Johan E.');
        $response->assertSee('Snabb service och väldigt professionellt bemötande.');
    }
}
```

- [ ] **Step 2: Run it to verify it passes against today's inline markup**

Run: `php artisan test --filter=CompanyShowPagePartialsTest`
Expected: PASS — this test is characterizing *current* behavior before refactoring, not testing new behavior.

- [ ] **Step 3: Extract the gallery partial**

Create `resources/views/companies/partials/_gallery.blade.php` with exactly this content (copied verbatim from the current gallery block in `resources/views/companies/show.blade.php`, lines 197-217):
```blade
@if($company->images->where('type', 'gallery')->count())
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-images me-2 text-primary"></i>{{ __('companies.section_gallery') }}
    </div>
    <div class="card-body">
        <div class="row g-2">
            @foreach($company->images->where('type', 'gallery') as $img)
            <div class="col-6 col-md-4">
                <img src="{{ $img->url }}" alt="{{ $img->alt_text ?? $img->caption }}"
                     class="img-fluid rounded" loading="lazy">
                @if($img->caption)
                <p class="small text-muted mt-1 mb-0">{{ $img->caption }}</p>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif
```

- [ ] **Step 4: Extract the reviews partial**

Create `resources/views/companies/partials/_reviews.blade.php` with exactly this content (copied verbatim from the current reviews block in `resources/views/companies/show.blade.php`, lines 219-273):
```blade
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-star-half me-2 text-warning"></i>Omdömen
        @if($company->reviews_count)
        <span class="badge bg-warning text-dark ms-1">{{ $company->average_rating }} ({{ $company->reviews_count }})</span>
        @endif
    </div>
    <div class="card-body">
        @forelse($company->approvedReviews as $review)
        <div class="mb-3 pb-3 @if(!$loop->last) border-bottom @endif">
            <div class="d-flex justify-content-between">
                <strong>{{ $review->author_name }}</strong>
                <span class="text-warning">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
            </div>
            <p class="mb-0 small text-muted">{{ $review->comment }}</p>
        </div>
        @empty
        <p class="text-muted small mb-3">Det finns inga omdömen ännu. Bli först med att lämna ett omdöme!</p>
        @endforelse

        <hr>

        @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('companies.reviews.store', $company->slug) }}">
            @csrf
            <div class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="author_name" class="form-control form-control-sm @error('author_name') is-invalid @enderror"
                           placeholder="Ditt namn" value="{{ old('author_name') }}">
                    @error('author_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <select name="rating" class="form-select form-select-sm @error('rating') is-invalid @enderror">
                        @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected(old('rating') == $i)>{{ str_repeat('★', $i) }}</option>
                        @endfor
                    </select>
                    @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <textarea name="comment" rows="2" class="form-control form-control-sm @error('comment') is-invalid @enderror"
                              placeholder="Skriv ditt omdöme…">{{ old('comment') }}</textarea>
                    @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sm btn-primary">Skicka omdöme</button>
                </div>
            </div>
        </form>
    </div>
</div>
```

- [ ] **Step 5: Replace the inline blocks in `show.blade.php` with `@include`s**

In `resources/views/companies/show.blade.php`, replace the entire gallery block (the `@if($company->images->where('type', 'gallery')->count()) ... @endif` block) with:
```blade
@include('companies.partials._gallery', ['company' => $company])
```
Replace the entire reviews block (the `{{-- ── Reviews ── --}}` comment through its closing `</div>`) with:
```blade
@include('companies.partials._reviews', ['company' => $company])
```

- [ ] **Step 6: Run the regression test again to verify it still passes**

Run: `php artisan test --filter=CompanyShowPagePartialsTest`
Expected: PASS — confirms the extraction changed nothing observable.

- [ ] **Step 7: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure. In particular, `PublicReviewSubmissionTest` and `CompanySearchControllerTest` must still pass unchanged, since they exercise the page this task refactored.

- [ ] **Step 8: Commit**

```bash
git add resources/views/companies/partials/_gallery.blade.php resources/views/companies/partials/_reviews.blade.php \
        resources/views/companies/show.blade.php tests/Feature/CompanyShowPagePartialsTest.php
git commit -m "refactor: extract shared gallery and reviews partials from the company show page"
```

---

### Task 6: Template selection + Premium hero band and USP strip

**Files:**
- Modify: `app/Models/Company.php`
- Modify: `app/Http/Controllers/CompanyController.php`
- Create: `resources/views/companies/show-premium.blade.php`
- Modify: `lang/en/companies.php`, `lang/sv/companies.php`
- Test: `tests/Feature/PremiumProfileTemplateTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PremiumProfileTemplateTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyOpeningHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumProfileTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_premium_company_renders_the_premium_template(): void
    {
        $company = Company::factory()->premium()->create(['phone' => '019-123456']);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Kontakta oss');
        $response->assertSee('019-123456');
    }

    public function test_non_premium_company_does_not_render_the_premium_template(): void
    {
        $company = Company::factory()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee('Kontakta oss');
    }

    public function test_todays_opening_hour_accessor_returns_todays_row(): void
    {
        $company = Company::factory()->create();
        $todayIndex = (int) now()->format('N') - 1;

        $todayRow = CompanyOpeningHour::factory()->create([
            'company_id'  => $company->id,
            'day_of_week' => $todayIndex,
            'is_closed'   => false,
            'open_time'   => '09:00:00',
            'close_time'  => '17:00:00',
        ]);

        $company->refresh();

        $this->assertEquals($todayRow->id, $company->today_opening_hour?->id);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=PremiumProfileTemplateTest`
Expected: FAIL — `companies.show-premium` doesn't exist, `today_opening_hour` accessor doesn't exist, and the controller doesn't select a template based on `is_premium` yet.

- [ ] **Step 3: Add the `today_opening_hour` accessor**

In `app/Models/Company.php`, add this accessor near `getAverageRatingAttribute`:
```php
    public function getTodayOpeningHourAttribute(): ?CompanyOpeningHour
    {
        $todayIndex = (int) now()->format('N') - 1;

        return $this->openingHours->firstWhere('day_of_week', $todayIndex);
    }
```
(`CompanyOpeningHour` is in the same `App\Models` namespace, no import needed.)

- [ ] **Step 4: Update the controller**

In `app/Http/Controllers/CompanyController.php`, replace the `show` method:
```php
    public function show(string $slug)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->with(['financials', 'images', 'approvedReviews'])
            ->firstOrFail();

        return view('companies.show', compact('company'));
    }
```
with:
```php
    public function show(string $slug)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->with(['financials', 'images', 'approvedReviews', 'openingHours', 'socials', 'services', 'certifications', 'faqs'])
            ->firstOrFail();

        $view = $company->is_premium ? 'companies.show-premium' : 'companies.show';

        return view($view, compact('company'));
    }
```

- [ ] **Step 5: Add translation keys**

`lang/en/companies.php`, add near `badge_premium`:
```php
    'usp_fast_help_title'    => 'Fast Help',
    'usp_fast_help_desc'     => 'Usually on-site within 24h',
    'usp_fixed_price_title'  => 'Fixed Pricing',
    'usp_fixed_price_desc'   => 'No hidden fees',
    'usp_equipment_title'    => 'Modern Equipment',
    'usp_equipment_desc'     => 'Effective, gentle methods',
    'usp_guarantee_title'    => 'Satisfaction Guarantee',
    'usp_guarantee_desc'     => 'We stand behind our work',
    'cta_contact'            => 'Kontakta oss',
    'cta_call'               => 'Ring :phone',
    'cta_website'            => 'Besök hemsida',
    'open_today'             => 'Öppet idag',
    'closed_today'           => 'Stängt idag',
    'verified_company'       => 'Företaget är verifierat',
```
`lang/sv/companies.php`:
```php
    'usp_fast_help_title'    => 'Snabb hjälp',
    'usp_fast_help_desc'     => 'Oftast på plats inom 24h',
    'usp_fixed_price_title'  => 'Fast pris',
    'usp_fixed_price_desc'   => 'Inga dolda avgifter',
    'usp_equipment_title'    => 'Modern utrustning',
    'usp_equipment_desc'     => 'Effektiva och skonsamma metoder',
    'usp_guarantee_title'    => 'Nöjd-kund garanti',
    'usp_guarantee_desc'     => 'Vi lämnar garanti på våra arbeten',
    'cta_contact'            => 'Kontakta oss',
    'cta_call'               => 'Ring :phone',
    'cta_website'            => 'Besök hemsida',
    'open_today'             => 'Öppet idag',
    'closed_today'           => 'Stängt idag',
    'verified_company'       => 'Företaget är verifierat',
```

- [ ] **Step 6: Create the Premium template skeleton**

Create `resources/views/companies/show-premium.blade.php`:
```blade
@extends('layouts.app')

@section('title', $company->company_name)
@section('meta_description', $company->meta_description ?? $company->description)

@section('content')
<div class="container">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('companies.index') }}">{{ __('companies.breadcrumb') }}</a></li>
            <li class="breadcrumb-item active">{{ $company->company_name }}</li>
        </ol>
    </nav>

    {{-- ── Hero band ────────────────────────────────────────────────── --}}
    @php $heroImage = $company->images->firstWhere('type', 'hero'); @endphp
    <div class="rounded-4 mb-4 position-relative overflow-hidden text-white"
         style="background: var(--brand-dark); min-height: 320px;">
        @if($heroImage)
        <img src="{{ asset('storage/' . $heroImage->image_path) }}" alt="{{ $company->company_name }}"
             class="position-absolute top-0 end-0 h-100 d-none d-md-block"
             style="width:55%; object-fit:cover; opacity:0.85;">
        @endif

        <div class="p-4 p-md-5 position-relative" style="max-width: 640px;">
            <div class="d-flex align-items-center gap-3 mb-3">
                @if($company->logo_path)
                <img src="{{ asset('storage/' . $company->logo_path) }}"
                     alt="{{ $company->company_name }}"
                     class="rounded bg-white p-2" style="width:72px;height:72px;object-fit:contain;">
                @else
                <div class="rounded bg-white bg-opacity-25 d-flex align-items-center justify-content-center"
                     style="width:72px;height:72px;flex-shrink:0;">
                    <i class="bi bi-building" style="font-size:2rem;"></i>
                </div>
                @endif
                <div>
                    <h1 class="h3 mb-1 fw-bold">
                        {{ $company->company_name }}
                        @if($company->premium_badge)
                        <i class="bi bi-patch-check-fill text-info ms-1" style="font-size:1.1rem;"></i>
                        @endif
                    </h1>
                    @if($company->industry_description)
                    <div class="text-white-50">{{ $company->industry_description }}</div>
                    @endif
                    @if($company->reviews_count)
                    <div class="small mt-1">
                        <span class="text-warning">{{ str_repeat('★', round($company->average_rating)) }}</span>
                        {{ $company->average_rating }} ({{ $company->reviews_count }} omdömen)
                    </div>
                    @endif
                </div>
            </div>

            <div class="small text-white-50 mb-3 d-flex flex-wrap gap-3">
                @if($company->city)
                <span><i class="bi bi-geo-alt me-1"></i>{{ $company->city }}@if($company->county), {{ $company->county }}@endif</span>
                @endif
                @if($company->today_opening_hour)
                <span>
                    <i class="bi bi-clock me-1"></i>
                    @if(!$company->today_opening_hour->is_closed)
                        {{ __('companies.open_today') }} {{ substr($company->today_opening_hour->open_time, 0, 5) }}–{{ substr($company->today_opening_hour->close_time, 0, 5) }}
                    @else
                        {{ __('companies.closed_today') }}
                    @endif
                </span>
                @endif
                @if($company->premium_badge)
                <span><i class="bi bi-patch-check me-1"></i>{{ __('companies.verified_company') }}</span>
                @endif
            </div>

            @if($company->description)
            <p class="mb-4">{{ $company->description }}</p>
            @endif

            <div class="d-flex flex-wrap gap-2">
                <a href="#kontakta-oss" class="btn btn-light fw-semibold">
                    <i class="bi bi-send me-1"></i>{{ __('companies.cta_contact') }}
                </a>
                @if($company->phone)
                <a href="tel:{{ $company->phone }}" class="btn btn-outline-light">
                    <i class="bi bi-telephone me-1"></i>{{ __('companies.cta_call', ['phone' => $company->phone]) }}
                </a>
                @endif
                @if($company->website_url)
                <a href="{{ $company->website_url }}" target="_blank" rel="noopener" class="btn btn-outline-light">
                    <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('companies.cta_website') }}
                </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ── USP strip ────────────────────────────────────────────────── --}}
    <div class="row g-3 mb-4 text-center">
        @foreach([
            ['icon' => 'bi-lightning-charge', 'title' => __('companies.usp_fast_help_title'), 'desc' => __('companies.usp_fast_help_desc')],
            ['icon' => 'bi-tag', 'title' => __('companies.usp_fixed_price_title'), 'desc' => __('companies.usp_fixed_price_desc')],
            ['icon' => 'bi-gear', 'title' => __('companies.usp_equipment_title'), 'desc' => __('companies.usp_equipment_desc')],
            ['icon' => 'bi-shield-check', 'title' => __('companies.usp_guarantee_title'), 'desc' => __('companies.usp_guarantee_desc')],
        ] as $usp)
        <div class="col-6 col-md-3">
            <div class="p-3">
                <i class="bi {{ $usp['icon'] }} text-primary fs-3 d-block mb-2"></i>
                <div class="fw-semibold small">{{ $usp['title'] }}</div>
                <div class="text-muted small">{{ $usp['desc'] }}</div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            {{-- Left column sections added in Task 7 --}}
        </div>
        <div class="col-lg-4">
            {{-- Right column sections added in Task 8 --}}
        </div>
    </div>

</div>
@endsection
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=PremiumProfileTemplateTest`
Expected: PASS (3 tests).

- [ ] **Step 8: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 9: Commit**

```bash
git add app/Models/Company.php app/Http/Controllers/CompanyController.php \
        resources/views/companies/show-premium.blade.php lang/en/companies.php lang/sv/companies.php \
        tests/Feature/PremiumProfileTemplateTest.php
git commit -m "feat: select Premium template for premium companies, add hero band and USP strip"
```

---

### Task 7: Premium left column — about, services, lead form, reviews, map

**Files:**
- Modify: `resources/views/companies/show-premium.blade.php`
- Modify: `config/services.php`
- Modify: `.env.example`
- Test: `tests/Feature/PremiumProfileLeftColumnTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PremiumProfileLeftColumnTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumProfileLeftColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_render_when_present(): void
    {
        $company = Company::factory()->premium()->create();
        CompanyService::factory()->create([
            'company_id'  => $company->id,
            'title'       => 'Avloppsspolning',
            'description' => 'Högtrycksspolning av avlopp för borttagning av fett, slam och stopp.',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Avloppsspolning');
    }

    public function test_lead_form_is_present_with_correct_action(): void
    {
        $company = Company::factory()->premium()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(route('companies.leads.store', $company->slug), false);
    }

    public function test_map_link_uses_full_address(): void
    {
        $company = Company::factory()->premium()->create([
            'street_address' => 'Stortorget 12',
            'postal_code'    => '703 61',
            'city'           => 'Örebro',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(urlencode($company->full_address), false);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=PremiumProfileLeftColumnTest`
Expected: FAIL — none of these sections exist in the template yet.

- [ ] **Step 3: Add the Google Maps Embed API key config**

In `config/services.php`, add near the other service entries:
```php
    'google_maps' => [
        'embed_key' => env('GOOGLE_MAPS_EMBED_API_KEY'),
    ],
```

In `.env.example`, add:
```
GOOGLE_MAPS_EMBED_API_KEY=
```

- [ ] **Step 4: Fill in the left column**

In `resources/views/companies/show-premium.blade.php`, replace:
```blade
        <div class="col-lg-8">
            {{-- Left column sections added in Task 7 --}}
        </div>
```
with:
```blade
        <div class="col-lg-8">

            {{-- Om företaget --}}
            @if($company->description || $company->extended_description)
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-building me-2 text-primary"></i>Om företaget
                </div>
                <div class="card-body">
                    @if($company->description)
                    <p class="mb-0">{{ $company->description }}</p>
                    @endif
                    @if($company->extended_description)
                    <hr>
                    <div class="text-body">{!! nl2br(e($company->extended_description)) !!}</div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Våra tjänster --}}
            @if($company->services->isNotEmpty())
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-tools me-2 text-primary"></i>Våra tjänster
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach($company->services as $service)
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <i class="bi {{ $service->icon ?? 'bi-check-circle' }} text-primary fs-4"></i>
                                <div>
                                    <div class="fw-semibold">{{ $service->title }}</div>
                                    @if($service->description)
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($service->description, 100) }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- Lead capture --}}
            <div class="card border-0 shadow-sm mb-4" id="kontakta-oss">
                <div class="card-body text-white" style="background: var(--brand-blue); border-radius: .375rem;">
                    <h5 class="fw-bold mb-1">Behöver du hjälp?</h5>
                    <p class="mb-3">Fyll i formuläret så hör vi av oss så snart vi kan.</p>

                    @if(session('lead_success'))
                    <div class="alert alert-success py-2 small">{{ session('lead_success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('companies.leads.store', $company->slug) }}">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-6">
                                <input type="text" name="name" class="form-control form-control-sm @error('name') is-invalid @enderror"
                                       placeholder="Ditt namn" value="{{ old('name') }}">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="contact" class="form-control form-control-sm @error('contact') is-invalid @enderror"
                                       placeholder="Telefon eller e-post" value="{{ old('contact') }}">
                                @error('contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <textarea name="message" rows="2" class="form-control form-control-sm @error('message') is-invalid @enderror"
                                          placeholder="Vad behöver du hjälp med?">{{ old('message') }}</textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-light btn-sm fw-semibold">Kontakta oss</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @include('companies.partials._reviews', ['company' => $company])

            {{-- Hitta hit --}}
            @if($company->full_address)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-map me-2 text-primary"></i>Hitta hit
                </div>
                <div class="card-body">
                    @if(config('services.google_maps.embed_key'))
                    <div class="ratio ratio-16x9 mb-2">
                        <iframe src="https://www.google.com/maps/embed/v1/place?key={{ config('services.google_maps.embed_key') }}&q={{ urlencode($company->full_address) }}"
                                style="border:0;" allowfullscreen loading="lazy"></iframe>
                    </div>
                    @endif
                    <p class="small text-muted mb-1">{{ $company->full_address }}</p>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($company->full_address) }}"
                       target="_blank" rel="noopener" class="small">
                        Visa större karta <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </div>
            </div>
            @endif

        </div>
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=PremiumProfileLeftColumnTest`
Expected: PASS (3 tests).

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 7: Commit**

```bash
git add resources/views/companies/show-premium.blade.php config/services.php .env.example \
        tests/Feature/PremiumProfileLeftColumnTest.php
git commit -m "feat: add about/services/lead-form/reviews/map sections to Premium left column"
```

---

### Task 8: Premium right column — contact/hours/socials, certifications, gallery, FAQ

**Files:**
- Modify: `resources/views/companies/show-premium.blade.php`
- Test: `tests/Feature/PremiumProfileRightColumnTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PremiumProfileRightColumnTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyCertification;
use App\Models\CompanyFaq;
use App\Models\CompanyOpeningHour;
use App\Models\CompanySocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumProfileRightColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_hours_and_socials_render_in_contact_card(): void
    {
        $company = Company::factory()->premium()->create();

        $todayIndex = (int) now()->format('N') - 1;
        CompanyOpeningHour::factory()->create([
            'company_id'  => $company->id,
            'day_of_week' => $todayIndex,
            'is_closed'   => false,
            'open_time'   => '07:00:00',
            'close_time'  => '18:00:00',
        ]);

        CompanySocial::factory()->create([
            'company_id' => $company->id,
            'platform'   => 'facebook',
            'url'        => 'https://facebook.com/sanitetsverige',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('07:00');
        $response->assertSee('18:00');
        $response->assertSee('https://facebook.com/sanitetsverige', false);
    }

    public function test_certifications_render(): void
    {
        $company = Company::factory()->premium()->create();
        CompanyCertification::factory()->create([
            'company_id' => $company->id,
            'title'      => 'Auktoriserat VVS-företag',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Auktoriserat VVS-företag');
    }

    public function test_faqs_render(): void
    {
        $company = Company::factory()->premium()->create();
        CompanyFaq::factory()->create([
            'company_id' => $company->id,
            'question'   => 'Hur snabbt kan ni vara på plats?',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Hur snabbt kan ni vara på plats?');
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=PremiumProfileRightColumnTest`
Expected: FAIL — none of these sections exist in the template yet.

- [ ] **Step 3: Fill in the right column**

In `resources/views/companies/show-premium.blade.php`, replace:
```blade
        <div class="col-lg-4">
            {{-- Right column sections added in Task 8 --}}
        </div>
```
with:
```blade
        <div class="col-lg-4">

            {{-- Kontaktuppgifter --}}
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-info-circle me-2 text-primary"></i>{{ __('companies.section_info') }}
                </div>
                <ul class="list-group list-group-flush">
                    @if($company->street_address)
                    <li class="list-group-item d-flex gap-2">
                        <i class="bi bi-geo-alt text-muted mt-1"></i>
                        <div>
                            {{ $company->street_address }}<br>
                            {{ $company->postal_code }} {{ $company->city }}<br>
                            @if($company->municipality)<small class="text-muted">{{ $company->municipality }}, {{ $company->county }}</small>@endif
                        </div>
                    </li>
                    @elseif($company->registered_address)
                    <li class="list-group-item d-flex gap-2">
                        <i class="bi bi-geo-alt text-muted mt-1"></i>
                        <div>{{ $company->registered_address }}</div>
                    </li>
                    @endif
                    @if($company->phone)
                    <li class="list-group-item">
                        <i class="bi bi-telephone me-2 text-muted"></i>
                        <a href="tel:{{ $company->phone }}">{{ $company->phone }}</a>
                    </li>
                    @endif
                    @if($company->email)
                    <li class="list-group-item">
                        <i class="bi bi-envelope me-2 text-muted"></i>
                        <a href="mailto:{{ $company->email }}">{{ $company->email }}</a>
                    </li>
                    @endif
                    @if($company->website_url)
                    <li class="list-group-item">
                        <i class="bi bi-globe me-2 text-muted"></i>
                        <a href="{{ $company->website_url }}" target="_blank" rel="noopener">
                            {{ parse_url($company->website_url, PHP_URL_HOST) }}
                            <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                        </a>
                    </li>
                    @endif
                    @if($company->openingHours->isNotEmpty())
                    <li class="list-group-item">
                        <i class="bi bi-clock me-2 text-muted"></i>
                        @if($company->today_opening_hour && !$company->today_opening_hour->is_closed)
                            {{ __('companies.open_today') }} {{ substr($company->today_opening_hour->open_time, 0, 5) }}–{{ substr($company->today_opening_hour->close_time, 0, 5) }}
                        @else
                            {{ __('companies.closed_today') }}
                        @endif
                        <a class="ms-1 small" data-bs-toggle="collapse" href="#opening-hours-week" role="button">Visa alla tider ▾</a>
                        <div class="collapse mt-2" id="opening-hours-week">
                            @php $dayNames = ['Måndag', 'Tisdag', 'Onsdag', 'Torsdag', 'Fredag', 'Lördag', 'Söndag']; @endphp
                            @foreach($company->openingHours as $hour)
                            <div class="d-flex justify-content-between small">
                                <span>{{ $dayNames[$hour->day_of_week] }}</span>
                                <span>{{ $hour->is_closed ? 'Stängt' : substr($hour->open_time, 0, 5).'–'.substr($hour->close_time, 0, 5) }}</span>
                            </div>
                            @endforeach
                        </div>
                    </li>
                    @endif
                    @if($company->socials->whereNotNull('url')->isNotEmpty())
                    <li class="list-group-item">
                        @php $socialIcons = ['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'linkedin' => 'bi-linkedin', 'google' => 'bi-google']; @endphp
                        @foreach($company->socials->whereNotNull('url') as $social)
                        <a href="{{ $social->url }}" target="_blank" rel="noopener" class="me-2 text-dark">
                            <i class="bi {{ $socialIcons[$social->platform] ?? 'bi-link-45deg' }} fs-5"></i>
                        </a>
                        @endforeach
                    </li>
                    @endif
                    @if($company->industry_description)
                    <li class="list-group-item">
                        <i class="bi bi-briefcase me-2 text-muted"></i>
                        {{ $company->industry_description }}
                        @if($company->industry_code)
                        <br><small class="text-muted">SNI: {{ $company->industry_code }}</small>
                        @endif
                    </li>
                    @endif
                </ul>
            </div>

            {{-- Certifieringar --}}
            @if($company->certifications->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Certifieringar &amp; försäkringar</div>
                <ul class="list-group list-group-flush">
                    @foreach($company->certifications as $cert)
                    <li class="list-group-item">
                        <i class="bi {{ $cert->icon ?? 'bi-patch-check' }} text-success me-2"></i>{{ $cert->title }}
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif

            @include('companies.partials._gallery', ['company' => $company])

            {{-- Vanliga frågor --}}
            @if($company->faqs->isNotEmpty())
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Vanliga frågor</div>
                <div class="accordion accordion-flush" id="faqAccordion">
                    @foreach($company->faqs as $faq)
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#faq-{{ $faq->id }}">
                                {{ $faq->question }}
                            </button>
                        </h2>
                        <div id="faq-{{ $faq->id }}" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body small">{{ $faq->answer }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=PremiumProfileRightColumnTest`
Expected: PASS (3 tests).

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 6: Commit**

```bash
git add resources/views/companies/show-premium.blade.php tests/Feature/PremiumProfileRightColumnTest.php
git commit -m "feat: add contact/hours/socials, certifications, gallery, and FAQ to Premium right column"
```

---

### Task 9: Final verification

- [ ] **Step 1: Run the entire automated suite**

Run: `php artisan test`
Expected: all tests pass except the known pre-existing, unrelated `Tests\Feature\ExampleTest` failure.

- [ ] **Step 2: Manual smoke check**

Using throwaway company fixtures (create via `php artisan tinker`, clean up afterward — do not leave test data in a shared database), and comparing side-by-side against `public/images/reference-images/premium.jpeg`:

- Create a premium company with a hero image (upload via the admin form), logo, description, at least one of each: service, certification, FAQ, opening-hours row, social link, gallery image, and one approved review.
- View the public page: confirm the hero band, USP strip, CTA buttons (call/website only appear if phone/website are set), "Öppet idag" reflects the actual current day's hours, socials render as icons, services/certifications/FAQ/gallery/reviews all render in their sections.
- Submit the lead-capture form: confirm it redirects back with the success message, confirm a `CompanyLead` row was created (`php artisan tinker`), and confirm (via `storage/logs/laravel.log`, since `MAIL_MAILER=log` in dev) that an email was "sent" to the company's address.
- View a non-premium company's public page: confirm it still renders the old, unchanged `companies.show` template.
- Confirm the admin leads page (`/admin/leads`) lists the submitted lead.

- [ ] **Step 3: Note remaining follow-up (out of scope for this plan)**

Sub-project 4 (Homepage + Free Profile + Mobile) remains: redesigning the free/basic company profile per `free.jpeg`, the homepage per `home.jpeg`, and general mobile-responsive polish across the site. Also out of scope, restated from the design spec: the custom service-area map polygon, the "Verksamhetsområde" served-cities list, and per-company USP customization — none of these were requested strongly enough to justify their added complexity, but could be revisited if the client asks for them specifically after seeing the shipped Premium page.
