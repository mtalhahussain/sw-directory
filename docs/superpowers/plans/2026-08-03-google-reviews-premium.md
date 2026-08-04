# Google Reviews for Premium Companies Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the internal company-review system with live Google Reviews for Premium companies, gated behind `is_premium`, and remove the now-unused internal review code.

**Architecture:** A new nullable `google_place_id` column on `companies`, a small `App\Services\GoogleReviewService` that calls the Google Places "Place Details" API and caches the result per place for 12h, and a rewritten `_reviews.blade.php` partial that branches three ways: non-Premium (blurred/locked upsell), Premium with live data (rating + reviews), Premium without data (friendly fallback). The old `CompanyReview` model/table/controllers/admin moderation UI are deleted once the new partial no longer needs them.

**Tech Stack:** Laravel (Blade views, Eloquent, `Illuminate\Support\Facades\Http`, `Illuminate\Support\Facades\Cache`), PHPUnit feature/unit tests, existing Bootstrap-based admin/public views.

Design reference: `docs/superpowers/specs/2026-08-03-google-reviews-premium-design.md`

---

## File Structure

**Create:**
- `database/migrations/2026_08_03_000001_add_google_place_id_to_companies_table.php`
- `database/migrations/2026_08_03_000002_drop_company_reviews_table.php`
- `app/Services/GoogleReviewService.php`
- `tests/Unit/Services/GoogleReviewServiceTest.php`
- `tests/Feature/Admin/CompanyGooglePlaceIdTest.php`
- `tests/Feature/CompanyReviewsSectionTest.php`

**Modify:**
- `app/Models/Company.php` — add `google_place_id` to `$fillable`; later, remove `reviews()`, `approvedReviews()`, `getAverageRatingAttribute()`, `getReviewsCountAttribute()`
- `config/services.php` — add `google_places` config block
- `.env`, `.env.example` — add `GOOGLE_PLACES_API_KEY`, `GOOGLE_PLACES_CACHE_TTL`
- `app/Http/Controllers/CompanyController.php` — `show()` fetches Google reviews for Premium companies
- `app/Http/Controllers/Admin/CompanyController.php` — validate `google_place_id`
- `resources/views/admin/companies/_form.blade.php` — new Place ID field
- `resources/views/companies/partials/_reviews.blade.php` — full rewrite (three branches)
- `resources/views/companies/show.blade.php`, `resources/views/companies/show-premium.blade.php` — pass `googleReviews` into the partial include
- `lang/en/companies.php`, `lang/sv/companies.php` — new review copy keys
- `lang/en/admin.php`, `lang/sv/admin.php` — new Place ID field labels; later, remove "Reviews moderation" block
- `lang/en/layout.php`, `lang/sv/layout.php` — later, remove `admin_reviews` nav key
- `routes/web.php` — later, remove review-related routes/imports
- `resources/views/layouts/admin.blade.php` — later, remove the Reviews nav link
- `tests/Feature/CompanyShowPagePartialsTest.php` — drop the old review assertion
- `tests/Feature/CompanyContentRelationsTest.php` — later, drop review-relation tests
- `tests/Unit/NewContentFactoriesTest.php` — later, drop `CompanyReview` factory assertion

**Delete (Task 7):**
- `app/Models/CompanyReview.php`
- `database/factories/CompanyReviewFactory.php`
- `app/Http/Controllers/ReviewController.php`
- `app/Http/Controllers/Admin/ReviewController.php`
- `resources/views/admin/reviews/` (directory)
- `tests/Feature/Admin/ReviewControllerTest.php`
- `tests/Feature/PublicReviewSubmissionTest.php`

---

### Task 1: `google_place_id` column + model field

**Files:**
- Create: `database/migrations/2026_08_03_000001_add_google_place_id_to_companies_table.php`
- Modify: `app/Models/Company.php:14-58` (fillable array)

- [ ] **Step 1: Write the migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('google_place_id')->nullable()->after('priority_order');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('google_place_id');
        });
    }
};
```

- [ ] **Step 2: Run the migration**

Run: `php artisan migrate`
Expected: `2026_08_03_000001_add_google_place_id_to_companies_table ... DONE`

- [ ] **Step 3: Add the field to `Company::$fillable`**

In `app/Models/Company.php`, inside the `$fillable` array, add `'google_place_id',` right after `'priority_order',` (line 26):

```php
        'is_premium',
        'premium_badge',
        'is_highlighted',
        'priority_order',
        'google_place_id',
        'logo_path',
```

- [ ] **Step 4: Verify with a quick tinker check**

Run: `php artisan tinker --execute="echo App\Models\Company::factory()->make(['google_place_id' => 'test'])->google_place_id;"`
Expected: `test`

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_08_03_000001_add_google_place_id_to_companies_table.php app/Models/Company.php
git commit -m "feat: add nullable google_place_id column to companies"
```

---

### Task 2: Config + environment variables

**Files:**
- Modify: `config/services.php:38-40`
- Modify: `.env:66` (after `GOOGLE_MAPS_EMBED_API_KEY`)
- Modify: `.env.example:67` (after `GOOGLE_MAPS_EMBED_API_KEY`)

- [ ] **Step 1: Add the `google_places` config block**

In `config/services.php`, after the existing `google_maps` block:

```php
    'google_maps' => [
        'embed_key' => env('GOOGLE_MAPS_EMBED_API_KEY'),
    ],

    'google_places' => [
        'api_key'   => env('GOOGLE_PLACES_API_KEY'),
        'cache_ttl' => env('GOOGLE_PLACES_CACHE_TTL', 43200), // seconds, default 12h
    ],

];
```

- [ ] **Step 2: Add env vars to `.env`**

In `.env`, directly below the `GOOGLE_MAPS_EMBED_API_KEY=...` line, add:

```
GOOGLE_PLACES_API_KEY=
GOOGLE_PLACES_CACHE_TTL=43200
```

(Leave `GOOGLE_PLACES_API_KEY` blank here — it's a real credential the site operator fills in; a server-side key with the "Places API" enabled and no HTTP-referrer restriction, since the call is made from the backend.)

- [ ] **Step 3: Add the same to `.env.example`**

In `.env.example`, directly below the `GOOGLE_MAPS_EMBED_API_KEY=` line, add:

```
GOOGLE_PLACES_API_KEY=
GOOGLE_PLACES_CACHE_TTL=43200
```

- [ ] **Step 4: Verify config resolves**

Run: `php artisan tinker --execute="echo config('services.google_places.cache_ttl');"`
Expected: `43200`

- [ ] **Step 5: Commit**

```bash
git add config/services.php .env.example
git commit -m "feat: add google_places config and env placeholders"
```

(`.env` is gitignored — nothing to stage there; the step above still edits the developer's local `.env` so the app boots without missing-config errors.)

---

### Task 3: `GoogleReviewService`

**Files:**
- Create: `app/Services/GoogleReviewService.php`
- Test: `tests/Unit/Services/GoogleReviewServiceTest.php`

- [ ] **Step 1: Write the failing tests**

Create `tests/Unit/Services/GoogleReviewServiceTest.php`:

```php
<?php

namespace Tests\Unit\Services;

use App\Models\Company;
use App\Services\GoogleReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_unavailable_when_no_place_id_is_set(): void
    {
        Http::fake();

        $company = Company::factory()->create(['google_place_id' => null]);

        $result = (new GoogleReviewService())->getReviews($company);

        $this->assertFalse($result['available']);
        Http::assertNothingSent();
    }

    public function test_returns_available_with_rating_and_reviews_on_success(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating'             => 4.5,
                    'user_ratings_total' => 120,
                    'url'                => 'https://maps.google.com/?cid=123',
                    'reviews'            => [
                        [
                            'author_name'               => 'Anna',
                            'rating'                     => 5,
                            'text'                       => 'Bra!',
                            'relative_time_description'  => 'a week ago',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = (new GoogleReviewService())->getReviews($company);

        $this->assertTrue($result['available']);
        $this->assertSame(4.5, $result['rating']);
        $this->assertSame(120, $result['total_ratings']);
        $this->assertSame('https://maps.google.com/?cid=123', $result['map_url']);
        $this->assertCount(1, $result['reviews']);
        $this->assertSame('Anna', $result['reviews'][0]['author']);
        $this->assertSame('Bra!', $result['reviews'][0]['text']);
    }

    public function test_returns_unavailable_when_google_status_is_not_ok(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'bad-id']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'NOT_FOUND'], 200),
        ]);

        $result = (new GoogleReviewService())->getReviews($company);

        $this->assertFalse($result['available']);
    }

    public function test_returns_unavailable_on_connection_exception(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $result = (new GoogleReviewService())->getReviews($company);

        $this->assertFalse($result['available']);
    }

    public function test_second_call_uses_cache_and_does_not_call_http_again(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => ['rating' => 4.0, 'user_ratings_total' => 10, 'reviews' => []],
            ], 200),
        ]);

        (new GoogleReviewService())->getReviews($company);
        (new GoogleReviewService())->getReviews($company);

        Http::assertSentCount(1);
    }

    public function test_failed_lookup_is_cached_briefly_to_avoid_hammering_the_api(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'UNKNOWN_ERROR'], 500),
        ]);

        (new GoogleReviewService())->getReviews($company);
        (new GoogleReviewService())->getReviews($company);

        // A failed lookup is still cached, just briefly (negative cache) — otherwise a
        // typo'd Place ID or a Google outage triggers a live, blocking HTTP call on
        // every single page view forever.
        Http::assertSentCount(1);
    }

    public function test_only_up_to_five_reviews_are_returned(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating'             => 4.0,
                    'user_ratings_total' => 10,
                    'reviews'            => array_fill(0, 7, [
                        'author_name'               => 'Someone',
                        'rating'                    => 5,
                        'text'                      => 'Great!',
                        'relative_time_description' => 'a month ago',
                    ]),
                ],
            ], 200),
        ]);

        $result = (new GoogleReviewService())->getReviews($company);

        $this->assertCount(5, $result['reviews']);
    }

    public function test_cache_key_is_scoped_to_the_current_locale(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => ['rating' => 4.0, 'user_ratings_total' => 10, 'reviews' => []],
            ], 200),
        ]);

        app()->setLocale('sv');
        (new GoogleReviewService())->getReviews($company);

        app()->setLocale('en');
        (new GoogleReviewService())->getReviews($company);

        // Different locale = different cache entry (Google returns translated review
        // text), so this must be a second real HTTP call, not a cache hit.
        Http::assertSentCount(2);
    }

    public function test_a_malformed_reviews_field_does_not_throw(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => ['rating' => 4.0, 'user_ratings_total' => 10, 'reviews' => 'not-an-array'],
            ], 200),
        ]);

        $result = (new GoogleReviewService())->getReviews($company);

        $this->assertFalse($result['available']);
    }
}
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test tests/Unit/Services/GoogleReviewServiceTest.php`
Expected: FAIL — `Class "App\Services\GoogleReviewService" not found`

- [ ] **Step 3: Write the service**

Create `app/Services/GoogleReviewService.php`:

```php
<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleReviewService
{
    private const ENDPOINT = 'https://maps.googleapis.com/maps/api/place/details/json';

    private const MAX_REVIEWS = 5;

    private const UNAVAILABLE = [
        'available'     => false,
        'rating'        => null,
        'total_ratings' => null,
        'reviews'       => [],
        'map_url'       => null,
    ];

    public function getReviews(Company $company): array
    {
        $placeId = $company->google_place_id;

        if (blank($placeId)) {
            return self::UNAVAILABLE;
        }

        $cacheKey = "google_places:{$placeId}:".app()->getLocale();

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        // Everything below can fail in ways that shouldn't escape as an uncaught
        // exception: a malformed Google payload, a cache-store outage, anything.
        // The whole point of this service is that the public page never breaks.
        try {
            $result = $this->fetch($company, $placeId);
        } catch (Throwable $e) {
            $this->logFailure($company, $placeId, $this->redact($e->getMessage()));
            $result = self::UNAVAILABLE;
        }

        // Cache failures too, just briefly — a typo'd Place ID or a Google outage
        // would otherwise trigger a live, blocking HTTP call on every page view.
        Cache::put($cacheKey, $result, $result['available']
            ? (int) config('services.google_places.cache_ttl', 43200)
            : 600);

        return $result;
    }

    private function fetch(Company $company, string $placeId): array
    {
        $response = Http::timeout(5)->get(self::ENDPOINT, [
            'place_id' => $placeId,
            'fields'   => 'rating,user_ratings_total,reviews,url',
            'language' => app()->getLocale(),
            'key'      => config('services.google_places.api_key'),
        ]);

        $status = $response->json('status');

        if (! $response->successful() || $status !== 'OK') {
            $this->logFailure($company, $placeId, ($status ?? 'no status').", HTTP {$response->status()}");

            return self::UNAVAILABLE;
        }

        $result = $response->json('result', []);
        $reviews = $result['reviews'] ?? [];

        if (! is_array($reviews)) {
            $this->logFailure($company, $placeId, 'reviews field was not an array');

            return self::UNAVAILABLE;
        }

        return [
            'available'     => true,
            'rating'        => $result['rating'] ?? null,
            'total_ratings' => $result['user_ratings_total'] ?? null,
            'map_url'       => $result['url'] ?? null,
            'reviews'       => array_map(
                fn (array $r) => [
                    'author'        => $r['author_name'] ?? '',
                    'rating'        => $r['rating'] ?? null,
                    'text'          => $r['text'] ?? '',
                    'relative_time' => $r['relative_time_description'] ?? '',
                ],
                array_slice(array_filter($reviews, 'is_array'), 0, self::MAX_REVIEWS)
            ),
        ];
    }

    private function logFailure(Company $company, string $placeId, string $reason): void
    {
        Log::warning('GoogleReviewService: failed to fetch place details', [
            'company_id' => $company->id,
            'place_id'   => $placeId,
            'reason'     => $reason,
        ]);
    }

    private function redact(string $message): string
    {
        $key = (string) config('services.google_places.api_key');

        return $key === '' ? $message : str_replace($key, '[REDACTED]', $message);
    }
}
```

**Design note (post-review correction):** the version above differs from an earlier draft of this task in five ways, all found by code review after an initial implementation: (1) the API key is redacted from any exception message before logging — Guzzle embeds the full request URL, including `?key=...`, in connection-error messages; (2) the cache key includes the current locale, since Google returns translated review text and this site serves both `sv` and `en`; (3) the try/catch wraps the whole fetch-and-cache path, not just the HTTP call, so a malformed payload or cache-store outage can't escape as an uncaught exception; (4) failed lookups are cached too, briefly (10 minutes), so a bad Place ID or a Google outage doesn't trigger a live blocking HTTP call on every single page view; (5) a non-array `reviews` field is treated as a failure rather than crashing the `array_map`.

- [ ] **Step 4: Run the tests to verify they pass**

Run: `php artisan test tests/Unit/Services/GoogleReviewServiceTest.php`
Expected: `OK (6 tests, ...)`

- [ ] **Step 5: Commit**

```bash
git add app/Services/GoogleReviewService.php tests/Unit/Services/GoogleReviewServiceTest.php
git commit -m "feat: add GoogleReviewService for fetching cached Place Details"
```

---

### Task 4: Admin — manual Place ID field

**Files:**
- Modify: `app/Http/Controllers/Admin/CompanyController.php:190-245` (`validateCompany`)
- Modify: `resources/views/admin/companies/_form.blade.php:215-257` (Display/Premium card)
- Modify: `lang/en/admin.php:175`, `lang/sv/admin.php:177`
- Test: `tests/Feature/Admin/CompanyGooglePlaceIdTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanyGooglePlaceIdTest.php`:

```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyGooglePlaceIdTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_admin_can_set_google_place_id_on_a_company(): void
    {
        $company = Company::factory()->create(['google_place_id' => null]);

        $response = $this->actingAs($this->admin())->put(route('admin.companies.update', $company), [
            'company_name'    => $company->company_name,
            'google_place_id' => 'ChIJN1t_tDeuEmsRUsoyG83frY4',
        ]);

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('companies', [
            'id'              => $company->id,
            'google_place_id' => 'ChIJN1t_tDeuEmsRUsoyG83frY4',
        ]);
    }

    public function test_google_place_id_can_be_cleared(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'old-id']);

        $this->actingAs($this->admin())->put(route('admin.companies.update', $company), [
            'company_name'    => $company->company_name,
            'google_place_id' => '',
        ]);

        $this->assertDatabaseHas('companies', [
            'id'              => $company->id,
            'google_place_id' => null,
        ]);
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Admin/CompanyGooglePlaceIdTest.php`
Expected: FAIL — `google_place_id` not persisted (validation strips unknown keys, so the column stays `null`/unchanged)

- [ ] **Step 3: Add validation**

In `app/Http/Controllers/Admin/CompanyController.php`, inside `validateCompany()`, add the rule next to `priority_order` (after line 204):

```php
            'priority_order'       => 'nullable|integer|min:0|max:9999',
            'google_place_id'      => 'nullable|string|max:255',
```

- [ ] **Step 4: Add the field to the admin form**

In `resources/views/admin/companies/_form.blade.php`, inside the "Display / Premium" card's `card-body`, after the existing `row g-3 align-items-center` block (after the closing `</div>` on line 255, before the card's closing `</div>` on line 256), add:

```html
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label small fw-medium">{{ __('admin.form_google_place_id') }}</label>
                    <input type="text" name="google_place_id" class="form-control form-control-sm @error('google_place_id') is-invalid @enderror"
                           value="{{ old('google_place_id', $company->google_place_id ?? '') }}"
                           placeholder="ChIJN1t_tDeuEmsRUsoyG83frY4">
                    @error('google_place_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text" style="font-size:.7rem;">
                        {{ __('admin.form_google_place_id_hint') }}
                        <a href="https://developers.google.com/maps/documentation/places/web-service/place-id" target="_blank" rel="noopener">{{ __('admin.form_google_place_id_link') }}</a>
                    </div>
                </div>
            </div>
```

- [ ] **Step 5: Add the lang keys**

In `lang/en/admin.php`, after line 175 (`'form_priority_hint' => 'Lower = higher up',`):

```php
    'form_google_place_id'      => 'Google Place ID',
    'form_google_place_id_hint' => 'Paste the company\'s Google Place ID to show live Google reviews.',
    'form_google_place_id_link' => 'Find a Place ID',
```

In `lang/sv/admin.php`, after line 177 (`'form_priority_hint' => 'Lägre = högre upp',`):

```php
    'form_google_place_id'      => 'Google Place-ID',
    'form_google_place_id_hint' => 'Klistra in företagets Google Place-ID för att visa Google-recensioner.',
    'form_google_place_id_link' => 'Hitta ett Place-ID',
```

- [ ] **Step 6: Run the test to verify it passes**

Run: `php artisan test tests/Feature/Admin/CompanyGooglePlaceIdTest.php`
Expected: `OK (2 tests, ...)`

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/Admin/CompanyController.php resources/views/admin/companies/_form.blade.php lang/en/admin.php lang/sv/admin.php tests/Feature/Admin/CompanyGooglePlaceIdTest.php
git commit -m "feat: let admins manually set a company's Google Place ID"
```

---

### Task 5: Wire `GoogleReviewService` into the show page

**Files:**
- Modify: `app/Http/Controllers/CompanyController.php:1-8, 175-187`

- [ ] **Step 1: Add the import**

In `app/Http/Controllers/CompanyController.php`, add to the `use` block (after line 6):

```php
use App\Models\Company;
use App\Services\CompanySearchService;
use App\Services\GoogleReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
```

- [ ] **Step 2: Update `show()`**

Replace the `show()` method (lines 175-187):

```php
    public function show(string $slug, GoogleReviewService $googleReviewService)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->with(['financials', 'images', 'openingHours', 'socials', 'services', 'certifications', 'faqs'])
            ->firstOrFail();

        $view = $company->is_premium ? 'companies.show-premium' : 'companies.show';

        $similar = $this->similarCompanies($company);

        $googleReviews = ($company->is_premium && $company->google_place_id)
            ? $googleReviewService->getReviews($company)
            : null;

        return view($view, compact('company', 'similar', 'googleReviews'));
    }
```

Note: `'approvedReviews'` is dropped from the eager-load list — nothing reads that relation once Task 6 rewrites the partial, and Task 7 removes it from the model entirely.

- [ ] **Step 3: Run the existing show-page tests to confirm nothing broke yet**

Run: `php artisan test tests/Feature/CompanyShowPagePartialsTest.php`
Expected: `OK` (the old partial still renders; `approvedReviews` lazy-loads fine even though it's no longer eager-loaded)

- [ ] **Step 4: Commit**

```bash
git add app/Http/Controllers/CompanyController.php
git commit -m "feat: fetch Google reviews for premium companies on the show page"
```

---

### Task 6: Rewrite the reviews partial (the actual swap)

**Files:**
- Modify: `resources/views/companies/partials/_reviews.blade.php` (full rewrite)
- Modify: `resources/views/companies/show.blade.php:213`
- Modify: `resources/views/companies/show-premium.blade.php:200`
- Modify: `lang/en/companies.php:44-45`, `lang/sv/companies.php:44-45`
- Modify: `tests/Feature/CompanyShowPagePartialsTest.php` (drop the review assertion)
- Test: `tests/Feature/CompanyReviewsSectionTest.php`

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/CompanyReviewsSectionTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CompanyReviewsSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_premium_company_shows_locked_placeholder_and_never_calls_google(): void
    {
        Http::fake();

        $company = Company::factory()->create([
            'is_premium'      => false,
            'google_place_id' => 'abc123',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.reviews_upsell_cta'));
        Http::assertNothingSent();
    }

    public function test_premium_company_without_place_id_shows_fallback(): void
    {
        Http::fake();

        $company = Company::factory()->premium()->create(['google_place_id' => null]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.reviews_unavailable'));
        Http::assertNothingSent();
    }

    public function test_premium_company_with_place_id_shows_live_google_rating(): void
    {
        $company = Company::factory()->premium()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating'             => 4.7,
                    'user_ratings_total' => 42,
                    'url'                => 'https://maps.google.com/?cid=999',
                    'reviews'            => [
                        [
                            'author_name'              => 'Erik',
                            'rating'                    => 5,
                            'text'                      => 'Toppenservice!',
                            'relative_time_description' => 'en vecka sedan',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('4.7');
        $response->assertSee('Erik');
        $response->assertSee('Toppenservice!');
    }

    public function test_premium_company_shows_fallback_when_google_api_fails(): void
    {
        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'REQUEST_DENIED'], 200),
        ]);

        $company = Company::factory()->premium()->create(['google_place_id' => 'abc123']);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.reviews_unavailable'));
    }
}
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test tests/Feature/CompanyReviewsSectionTest.php`
Expected: FAIL — the placeholder/fallback copy isn't rendered yet by the old partial

- [ ] **Step 3: Add the new lang keys**

In `lang/en/companies.php`, replace lines 43-44 (`'map_upsell_desc'` / `'map_upsell_cta'` stay — add new keys right after them):

```php
    'map_upsell_desc'      => 'Unlock the interactive map with a Premium profile.',
    'map_upsell_cta'       => 'Upgrade to Premium',
    'section_reviews'          => 'Reviews',
    'reviews_none_yet'         => 'No reviews yet.',
    'reviews_view_on_google'   => 'View all reviews on Google',
    'reviews_unavailable'      => 'Reviews are unavailable right now.',
    'reviews_upsell_desc'      => 'Unlock Google reviews with a Premium profile.',
    'reviews_upsell_cta'       => 'Upgrade to Premium',
```

In `lang/sv/companies.php`, same position:

```php
    'map_upsell_desc'      => 'Lås upp den interaktiva kartan med en Premium-profil.',
    'map_upsell_cta'       => 'Uppgradera till Premium',
    'section_reviews'          => 'Omdömen',
    'reviews_none_yet'         => 'Inga recensioner ännu.',
    'reviews_view_on_google'   => 'Visa alla recensioner på Google',
    'reviews_unavailable'      => 'Recensioner kan inte visas just nu.',
    'reviews_upsell_desc'      => 'Lås upp Google-recensioner med en Premium-profil.',
    'reviews_upsell_cta'       => 'Uppgradera till Premium',
```

- [ ] **Step 4: Rewrite the partial**

Replace the entire contents of `resources/views/companies/partials/_reviews.blade.php`:

```blade
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-star-half me-2 text-warning"></i>{{ __('companies.section_reviews') }}
        @if($company->is_premium && ($googleReviews['available'] ?? false))
        <span class="badge bg-warning text-dark ms-1">{{ $googleReviews['rating'] }} ({{ $googleReviews['total_ratings'] }})</span>
        @endif
    </div>
    <div class="card-body">
        @if($company->is_premium)
            @if($googleReviews['available'] ?? false)
                @forelse($googleReviews['reviews'] as $review)
                <div class="mb-3 pb-3 @if(!$loop->last) border-bottom @endif">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $review['author'] }}</strong>
                        <span class="text-warning">{{ str_repeat('★', $review['rating']) }}{{ str_repeat('☆', 5 - $review['rating']) }}</span>
                    </div>
                    <p class="mb-1 small text-muted">{{ $review['text'] }}</p>
                    <p class="mb-0 small text-muted"><em>{{ $review['relative_time'] }}</em></p>
                </div>
                @empty
                <p class="text-muted small mb-0">{{ __('companies.reviews_none_yet') }}</p>
                @endforelse

                @if($googleReviews['map_url'])
                <hr>
                <a href="{{ $googleReviews['map_url'] }}" target="_blank" rel="noopener" class="small">
                    {{ __('companies.reviews_view_on_google') }} <i class="bi bi-box-arrow-up-right"></i>
                </a>
                @endif
            @else
                <p class="text-muted small mb-0">{{ __('companies.reviews_unavailable') }}</p>
            @endif
        @else
            <div class="position-relative ratio ratio-16x9 mb-2 rounded overflow-hidden">
                <div class="w-100 h-100" aria-hidden="true"
                     style="background: linear-gradient(135deg, #fff3cd, #ffe08a 45%, #fff3cd); filter: blur(6px); pointer-events: none;"></div>
                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center bg-dark bg-opacity-50 text-white p-3">
                    <i class="bi bi-lock-fill fs-3 mb-2"></i>
                    <p class="small mb-2">{{ __('companies.reviews_upsell_desc') }}</p>
                    <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-sm btn-warning fw-semibold">
                        {{ __('companies.reviews_upsell_cta') }}
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>
```

- [ ] **Step 5: Pass `googleReviews` into the include in both show views**

In `resources/views/companies/show.blade.php`, line 213:

```blade
            @include('companies.partials._reviews', ['company' => $company, 'googleReviews' => $googleReviews])
```

In `resources/views/companies/show-premium.blade.php`, line 200:

```blade
            @include('companies.partials._reviews', ['company' => $company, 'googleReviews' => $googleReviews])
```

- [ ] **Step 6: Update the old partials test**

Replace `tests/Feature/CompanyShowPagePartialsTest.php` in full (drops the `CompanyReview` half of the old combined test):

```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyShowPagePartialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_page_renders_gallery_image(): void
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

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Vårt team i aktion');
    }
}
```

- [ ] **Step 7: Run both test files to verify they pass**

Run: `php artisan test tests/Feature/CompanyReviewsSectionTest.php tests/Feature/CompanyShowPagePartialsTest.php`
Expected: `OK (5 tests, ...)`

- [ ] **Step 8: Commit**

```bash
git add resources/views/companies/partials/_reviews.blade.php resources/views/companies/show.blade.php resources/views/companies/show-premium.blade.php lang/en/companies.php lang/sv/companies.php tests/Feature/CompanyShowPagePartialsTest.php tests/Feature/CompanyReviewsSectionTest.php
git commit -m "feat: show Google reviews for premium, locked upsell for others"
```

---

### Task 7: Remove the internal review system

Nothing in the app depends on the internal review system anymore after Task 6 — this task deletes it.

**Files:**
- Delete: `app/Models/CompanyReview.php`, `database/factories/CompanyReviewFactory.php`, `app/Http/Controllers/ReviewController.php`, `app/Http/Controllers/Admin/ReviewController.php`, `resources/views/admin/reviews/index.blade.php`, `tests/Feature/Admin/ReviewControllerTest.php`, `tests/Feature/PublicReviewSubmissionTest.php`
- Create: `database/migrations/2026_08_03_000002_drop_company_reviews_table.php`
- Modify: `app/Models/Company.php` (remove 4 methods)
- Modify: `routes/web.php` (remove imports + 3 route registrations)
- Modify: `resources/views/layouts/admin.blade.php:92-95`
- Modify: `lang/en/admin.php:355-369`, `lang/sv/admin.php:357-371`
- Modify: `lang/en/layout.php:33`, `lang/sv/layout.php:33`
- Modify: `tests/Feature/CompanyContentRelationsTest.php`
- Modify: `tests/Unit/NewContentFactoriesTest.php`

- [ ] **Step 1: Delete the dead files**

```bash
git rm app/Models/CompanyReview.php database/factories/CompanyReviewFactory.php app/Http/Controllers/ReviewController.php app/Http/Controllers/Admin/ReviewController.php resources/views/admin/reviews/index.blade.php tests/Feature/Admin/ReviewControllerTest.php tests/Feature/PublicReviewSubmissionTest.php
```

- [ ] **Step 2: Drop the table**

Create `database/migrations/2026_08_03_000002_drop_company_reviews_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('company_reviews');
    }

    public function down(): void
    {
        Schema::create('company_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('author_name');
            $table->unsignedTinyInteger('rating'); // 1-5
            $table->text('comment');
            $table->boolean('is_approved')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'is_approved']);
        });
    }
};
```

Run: `php artisan migrate`
Expected: `2026_08_03_000002_drop_company_reviews_table ... DONE`

- [ ] **Step 3: Remove the relation/accessors from `Company`**

In `app/Models/Company.php`, remove these four methods entirely:

```php
    public function reviews()
    {
        return $this->hasMany(CompanyReview::class);
    }
```

(between `services()` and `leads()`)

```php
    public function approvedReviews()
    {
        return $this->hasMany(CompanyReview::class)->where('is_approved', true);
    }
```

(between `leads()` and `scopeActive()`)

```php
    public function getAverageRatingAttribute(): ?float
    {
        $avg = $this->relationLoaded('approvedReviews')
            ? $this->approvedReviews->avg('rating')
            : $this->approvedReviews()->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function getReviewsCountAttribute(): int
    {
        return $this->relationLoaded('approvedReviews')
            ? $this->approvedReviews->count()
            : $this->approvedReviews()->count();
    }
```

(between `getFullAddressAttribute()` and `getTodayOpeningHourAttribute()`)

- [ ] **Step 4: Remove routes**

In `routes/web.php`, remove these two `use` lines (18 and 21):

```php
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\ReviewController;
```

Remove this block (lines 46-48):

```php
Route::post('/foretag/{slug}/reviews', [ReviewController::class, 'store'])
    ->name('companies.reviews.store')
    ->middleware('throttle:5,1');
```

Remove this block (lines 130-133):

```php
        // Reviews moderation (top-level, spans all companies)
        Route::get('/reviews',            [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
        Route::delete('/reviews/{review}',        [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
```

- [ ] **Step 5: Remove the admin nav link**

In `resources/views/layouts/admin.blade.php`, remove lines 92-95:

```blade
        <a href="{{ route('admin.reviews.index') }}"
           class="nav-link @if(request()->routeIs('admin.reviews.*')) active @endif">
            <i class="bi bi-chat-square-text me-2"></i>{{ __('layout.admin_reviews') }}
        </a>
```

- [ ] **Step 6: Remove now-unused lang keys**

In `lang/en/admin.php`, remove lines 355-369 (the entire "Reviews moderation" block, from the `// Reviews moderation` comment through `'reviews_confirm_delete'`).

In `lang/sv/admin.php`, remove the equivalent block (lines 357-371).

In `lang/en/layout.php`, remove line 33: `'admin_reviews'      => 'Reviews',`

In `lang/sv/layout.php`, remove line 33: `'admin_reviews'      => 'Recensioner',`

- [ ] **Step 7: Update `CompanyContentRelationsTest`**

Replace `tests/Feature/CompanyContentRelationsTest.php` in full:

```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyContentRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_has_all_five_content_relations(): void
    {
        $company = Company::factory()->create();

        $company->openingHours()->create(['day_of_week' => 0, 'is_closed' => true]);
        $company->socials()->create(['platform' => 'facebook', 'url' => 'https://facebook.com/test']);
        $company->faqs()->create(['question' => 'Q?', 'answer' => 'A.', 'sort_order' => 0]);
        $company->certifications()->create(['title' => 'ISO 9001', 'sort_order' => 0]);
        $company->services()->create(['title' => 'Målning', 'sort_order' => 0]);

        $company->refresh();

        $this->assertCount(1, $company->openingHours);
        $this->assertCount(1, $company->socials);
        $this->assertCount(1, $company->faqs);
        $this->assertCount(1, $company->certifications);
        $this->assertCount(1, $company->services);
    }
}
```

- [ ] **Step 8: Update `NewContentFactoriesTest`**

Replace `tests/Unit/NewContentFactoriesTest.php` in full:

```php
<?php

namespace Tests\Unit;

use App\Models\CompanyCertification;
use App\Models\CompanyFaq;
use App\Models\CompanyOpeningHour;
use App\Models\CompanyService;
use App\Models\CompanySocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewContentFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_five_factories_create_valid_records(): void
    {
        $this->assertNotNull(CompanyOpeningHour::factory()->create());
        $this->assertNotNull(CompanySocial::factory()->create());
        $this->assertNotNull(CompanyFaq::factory()->create());
        $this->assertNotNull(CompanyCertification::factory()->create());
        $this->assertNotNull(CompanyService::factory()->create());
    }
}
```

- [ ] **Step 9: Run the full test suite**

Run: `php artisan test`
Expected: `OK` — no failures, no references to `CompanyReview` remaining anywhere

- [ ] **Step 10: Commit**

```bash
git add -A
git commit -m "refactor: remove the internal review system (superseded by Google reviews)"
```

---

### Task 8: Final verification

- [ ] **Step 1: Run the full test suite one more time from a clean slate**

Run: `php artisan test`
Expected: `OK`, all green

- [ ] **Step 2: Grep for leftover references**

Run: `grep -rn "CompanyReview\|company_reviews\|reviews.approve\|reviews.destroy\|admin_reviews" app resources routes lang tests`
Expected: no output (empty)

- [ ] **Step 3: Manually sanity-check the three view branches**

Run: `php artisan tinker --execute="app(\App\Services\GoogleReviewService::class)->getReviews(\App\Models\Company::factory()->create(['is_premium' => true, 'google_place_id' => null]));"`
Expected: array with `'available' => false` and no exception

This confirms the fallback path never throws even outside the test suite.

---

## Post-Implementation Notes

All 8 tasks shipped and were reviewed (spec compliance + code quality, with fix/re-review loops) individually, then the whole feature was reviewed once more holistically across all 13+ commits. That final pass caught two things no single task's diff could, since each was a fix applied in one file/task that didn't get propagated to a sibling introduced in a later task:

- **`GoogleReviewService`'s malformed-payload path bypassed the failure cache** — a non-array `reviews` field from Google threw past the inner try/catch into the outer one, which returns `UNAVAILABLE` without reaching the cache-write line. Fixed in `1e23ea3`: the `reviews` field is now guarded to an array (or empty) before the mapping runs, so this case flows through the normal cache-write path instead. Also added a TTL floor (`max(3600, ...)`) so a bad `GOOGLE_PLACES_CACHE_TTL` env value can't silently disable caching entirely.
- **`show-premium.blade.php`'s hero-band rating render wasn't clamped** the way `_reviews.blade.php`'s was (Task 6's fix in `fb81ea8` only touched the card partial; the hero band was repointed to `$googleReviews` two commits later, in `e1f69aa`/`36e756f`, and inherited the unclamped version). Fixed in `2ee7298`.

Known drift between this document and the shipped code, left as a historical record rather than rewritten (Task 3 already got an inline "design note" for its own post-review changes — see above):

- The Task 6 code block above still shows the pre-fix badge guard (missing `$googleReviews['rating'] !== null`) and unclamped star rendering — the shipped `_reviews.blade.php` has both fixes (from `fb81ea8`).
- The hero-band repoint (`e1f69aa`, `36e756f`, `2ee7298`) isn't described anywhere above — Task 5/6 as written only accounted for the `_reviews` partial, not the separate rating display in the Premium hero band. That gap is exactly what those three commits closed.
- The design spec (`docs/superpowers/specs/2026-08-03-google-reviews-premium-design.md`) also drifted in three small ways during implementation: it doesn't mention the locale suffix on the cache key, it says failed lookups aren't cached at all (they are, briefly), and it lists a `profile_photo_url` field that was dropped as unused (YAGNI) during Task 3.
