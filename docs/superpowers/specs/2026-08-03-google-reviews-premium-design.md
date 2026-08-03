# Google Reviews for Premium Companies — Design

## Background

The company profile page (`resources/views/companies/show.blade.php` and
`show-premium.blade.php`, both via `companies.partials._reviews`) currently shows an
internal review system: visitors submit `author_name` / `rating` / `comment` through
a public form (`ReviewController@store`), reviews land as `is_approved = false`, and
an admin queue (`Admin\ReviewController`) approves or deletes them before they appear
publicly via `Company::approvedReviews()`.

This is being replaced with live Google Reviews, but **only for Premium companies**
(`is_premium = true`). Non-Premium companies lose the review feature entirely and
instead see a blurred/locked upsell placeholder — the same visual pattern already
used for the map on non-Premium profiles (`companies/partials/_map.blade.php`).

Since nothing will be able to produce new internal reviews once this ships, the
internal review system (model, table, controllers, admin UI, routes, nav link, old
review data) is removed outright rather than left as dead code.

## Scope Decisions

- **Full removal of the internal review system.** `company_reviews` table, its model,
  factory, both controllers, the admin moderation views, all related routes, the
  admin nav link, and associated lang keys are deleted. Existing review data is not
  migrated or preserved anywhere.
- **Google Places API, legacy Place Details endpoint** (`maps/api/place/details/json`
  with `fields=rating,user_ratings_total,reviews,url`), not the newer Places API
  (New) v1. The legacy endpoint is simpler (query-string API key, no field-mask
  header syntax) and is still fully supported. Google's `reviews` field returns at
  most 5 reviews chosen by Google as "most relevant," not truly the newest — this is
  a Google API limitation, not a bug in this implementation.
- **Separate API key**, `GOOGLE_PLACES_API_KEY`, distinct from the existing
  `GOOGLE_MAPS_EMBED_API_KEY`. The embed key is a browser/referrer-restricted key used
  client-side in an iframe URL; the Places lookup happens server-side and needs a key
  without a referrer restriction. Reusing the embed key would require loosening its
  restrictions, which is unnecessary risk.
- **Fetch point: the controller, not the view.** `CompanyController@show` calls the
  new service only when `is_premium` and `google_place_id` are both set, and passes
  the result down to the view — mirroring how `$similar` is already computed there.
  The partial itself stays "dumb" (no service calls from Blade), consistent with how
  `_map.blade.php` only builds a URL, never calls an API.
- **No API calls for non-Premium companies, ever.** This is enforced in the
  controller (the service is simply never invoked), and is covered by a test that
  asserts zero HTTP calls fire for a non-Premium company's profile page.
- **Cache per Place ID**, not per company, since the underlying Google data is keyed
  by place, TTL 12 hours (`GOOGLE_PLACES_CACHE_TTL`, seconds, default `43200`).
- **Failure and "not configured" collapse to the same fallback.** Whether a Premium
  company has no `google_place_id` set, or the API call fails/times out/returns a
  non-OK status, the visitor sees the same friendly fallback message. The distinction
  only matters for logging (`Log::warning` on actual API failures, silent on "not
  configured").

## Data Model

New nullable column on `companies`:

```php
Schema::table('companies', function (Blueprint $table) {
    $table->string('google_place_id')->nullable()->after('priority_order');
});
```

Added to `Company::$fillable`. No cast needed (plain string).

## Service — `App\Services\GoogleReviewService`

Single public entry point:

```php
public function getReviews(Company $company): array
```

Returns a plain array shape, always, never throws:

```php
[
    'available'     => bool,
    'rating'        => ?float,   // Google's aggregate rating, e.g. 4.3
    'total_ratings' => ?int,     // Google's total rating count
    'reviews'       => array,    // up to 5: ['author', 'rating', 'text', 'relative_time', 'profile_photo_url']
    'map_url'       => ?string,  // Google's "url" field — link to the place on Google Maps
]
```

Internals:
- Returns `['available' => false, ...nulls]` immediately if `$company->google_place_id`
  is empty — no HTTP call, no cache entry.
- Otherwise wraps the call in `Cache::remember("google_places:{$placeId}", $ttl, ...)`.
- Calls the Place Details endpoint via `Illuminate\Support\Facades\Http`, short timeout
  (5s), `retry()` not used (a stale cached fallback is fine; we don't want to hammer
  the API on a bad connection).
- Treats any exception, non-2xx HTTP response, or a Google `status` other than `"OK"`
  as unavailable: logs a warning with company id + place id + reason, returns the
  unavailable shape (nothing is cached in this case, so the next request retries).

## Controller changes — `CompanyController@show`

```php
$googleReviews = ($company->is_premium && $company->google_place_id)
    ? app(GoogleReviewService::class)->getReviews($company)
    : null;
```

Passed to both `companies.show` and `companies.show-premium` views, which already
`@include('companies.partials._reviews', ['company' => $company])` — add
`'googleReviews' => $googleReviews` to both include calls.

## View — `companies/partials/_reviews.blade.php`

Same card shell as today. Three branches:

1. **Non-Premium** (`! $company->is_premium`): blurred/locked placeholder, same visual
   recipe as the non-Premium branch of `_map.blade.php` (blurred gradient background,
   lock icon, upsell copy, CTA button to `route('pages.show', 'for-foretag')`).
2. **Premium, `$googleReviews['available']`**: rating badge (`rating` + `total_ratings`),
   list of up to 5 reviews (author, star rating, text, relative time), a "view all
   reviews on Google" link using `map_url`.
3. **Premium, not available**: friendly fallback text (no Place ID configured yet /
   reviews temporarily unavailable — same copy either way), no form, no crash.

The old submit-review `<form>` is deleted — no branch of the new partial has one.

## Admin changes

`resources/views/admin/companies/_form.blade.php`, Display/Premium card: new field

```html
<input type="text" name="google_place_id" ...>
```

nullable, `max:255`, validated in `CompanyController::validateCompany()`. Short hint
text below the field pointing admins at Google's Place ID Finder tool so they can
paste the ID in manually — no lookup/autocomplete UI, per the "manually add/edit"
requirement.

## Removal List

- `app/Models/CompanyReview.php`
- `database/factories/CompanyReviewFactory.php`
- `app/Http/Controllers/ReviewController.php` (public store)
- `app/Http/Controllers/Admin/ReviewController.php` (moderation)
- `resources/views/admin/reviews/` (entire directory)
- New migration to `Schema::dropIfExists('company_reviews')`
- Routes in `routes/web.php`: `companies.reviews.store`, `reviews.index`,
  `reviews.approve`, `reviews.destroy`, plus their now-unused controller `use` imports
- Admin nav link in `resources/views/layouts/admin.blade.php` (~line 94)
- `Company` model: `reviews()`, `approvedReviews()`, `getAverageRatingAttribute()`,
  `getReviewsCountAttribute()`
- Lang keys: `admin.review_approved`, `admin.review_deleted`, `layout.admin_reviews`
  (both `lang/en` and `lang/sv`); add new keys for the fallback/upsell copy mirroring
  the existing `companies.map_upsell_desc` / `companies.map_upsell_cta` pattern
- Tests: delete `tests/Feature/Admin/ReviewControllerTest.php`; update
  `tests/Feature/CompanyContentRelationsTest.php`,
  `tests/Unit/NewContentFactoriesTest.php`,
  `tests/Feature/CompanyShowPagePartialsTest.php` to drop old-review assertions

## New Tests

- `GoogleReviewService` unit test: success (`Http::fake`), non-OK Google status,
  HTTP exception/timeout, cache hit skips a second HTTP call, missing place id skips
  the HTTP call entirely.
- Feature test on the company show page: Premium + place id set → renders rating;
  Premium + no place id → renders fallback copy; non-Premium → renders locked
  placeholder **and** asserts no HTTP request was sent (`Http::fake()` +
  `Http::assertNothingSent()`).
- Admin feature test: editing a company persists `google_place_id`.

## Error Handling Summary

| Condition                              | User sees              | Logged? |
|-----------------------------------------|-------------------------|---------|
| Non-Premium company                     | Locked/blurred upsell  | No (expected) |
| Premium, no `google_place_id`           | Friendly fallback       | No (expected) |
| Premium, API exception/timeout/non-OK   | Friendly fallback       | Yes, `Log::warning` |
| Premium, API success                    | Live rating + reviews  | No |
