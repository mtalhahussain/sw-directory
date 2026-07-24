# Admin Panel Additions — Design

Sub-project 2 of 4 in the Phase 2 redesign for Företagskatalogen.se. Sub-project 1
(Search & Data Foundation) is complete. The remaining two — Premium Profile
Redesign, Homepage + Free Profile + Mobile — depend on this one: the Premium
Profile template needs real admin-managed content (opening hours, socials, FAQ,
certifications, services, reviews) to render against.

## Background

None of the following exist anywhere in the schema, models, or admin panel today:
opening hours, social media links, FAQs, certifications, services, or customer
reviews. All six are required by the Premium Profile reference design. This
sub-project adds the data model, admin CRUD, and (for reviews specifically) a
public submission form with moderation — nothing user-facing on the public
profile pages beyond the review form itself; rendering this content into the
Premium Profile template is sub-project 3's job.

## Data Model

Six new tables, each with a `company_id` foreign key (cascade on delete):

- **`company_opening_hours`**: `day_of_week` (tinyint 0-6), `open_time` (time,
  nullable), `close_time` (time, nullable), `is_closed` (boolean). Exactly 7 rows
  per company (one per day) — a fixed structure, not a variable-length list.
- **`company_socials`**: `platform` (string, one of `facebook`/`instagram`/
  `linkedin`/`google`), `url` (string, nullable). Exactly 4 rows per company (one
  per fixed platform) — same fixed-structure approach as opening hours.
- **`company_faqs`**: `question` (string), `answer` (text), `sort_order`
  (unsigned smallint). Variable-length list.
- **`company_certifications`**: `title` (string), `icon` (string — a Bootstrap
  Icons class name, matching the icon convention already used elsewhere in this
  codebase, e.g. `bi-patch-check-fill`), `sort_order` (unsigned smallint).
  Variable-length list.
- **`company_services`**: `title` (string), `description` (text), `icon`
  (string, same convention), `sort_order` (unsigned smallint). Variable-length
  list. No pricing/category fields — out of scope per the client brief.
- **`company_reviews`**: `author_name` (string), `rating` (unsigned tinyint,
  1-5), `comment` (text), `is_approved` (boolean, default false). Publicly
  submitted, admin-moderated — never auto-approved.

`App\Models\Company` gains matching `hasMany` relations
(`openingHours()`, `socials()`, `faqs()`, `certifications()`, `services()`,
`reviews()`), a `scopeApprovedReviews($query)` (actually a relation-level
filter: `reviews()->where('is_approved', true)`, exposed as an
`approvedReviews()` relation method for easy eager-loading), and two accessors:
`averageRatingAttribute` (average `rating` across approved reviews only, or
`null` if none) and `reviewsCountAttribute` (count of approved reviews only).

New Eloquent models: `CompanyOpeningHour`, `CompanySocial`, `CompanyFaq`,
`CompanyCertification`, `CompanyService`, `CompanyReview` — each a thin
`belongsTo(Company::class)` model, following the existing `CompanyImage`/
`CompanyFinancial` convention (simple `$fillable`, no extra behavior).

## Admin Routes & Controllers

Follows the existing `CompanyFinancialController` precedent exactly — a nested
resource under a specific company, redirecting back to `admin.companies.show`
after every action, with no dedicated `index` view (the small lists render
directly inside `admin/companies/show.blade.php`, the same page financials
already appear on).

- **`Admin\CompanyFaqController`**, **`Admin\CompanyCertificationController`**,
  **`Admin\CompanyServiceController`** — three near-identical controllers, each
  with `create`/`store`/`edit`/`update`/`destroy` only (variable-length lists).
  Routes: `/admin/companies/{company}/faqs/...`, `/certifications/...`,
  `/services/...`.
- **`Admin\CompanyOpeningHourController`** — single `edit`/`update` pair. The
  `edit` view always renders exactly 7 rows (creating them with sensible
  defaults — closed, no times — on first access if they don't exist yet); `update`
  upserts all 7 in one request. No `create`/`destroy`.
- **`Admin\CompanySocialController`** — single `edit`/`update` pair, same
  upsert-all-at-once approach for the 4 fixed platform rows. No `create`/
  `destroy`.
- **`Admin\ReviewController`** — a **top-level** admin resource (`/admin/
  reviews`, not nested under a company), since moderation needs one queue across
  every company: `index` (filterable by `pending`/`approved` via a query param,
  same filter-pill convention as `Admin\CompanyController::index`), `approve`
  (PATCH, sets `is_approved = true`), `destroy` (used for both rejecting a
  pending review and removing an approved one later).

All six controllers/views follow the established admin conventions exactly:
Bootstrap card sections, `__('admin.xxx')` translation keys, CSRF + method
spoofing, flash-message redirects, the `admin` route-group middleware.

## Public Review Submission

- New public route: `POST /foretag/{slug}/reviews` (name:
  `companies.reviews.store`), handled by a new `ReviewController@store` (public
  namespace, separate from the admin one) — validates `author_name` (required,
  string, max 255), `rating` (required, integer, 1-5), `comment` (required,
  string, max 2000).
- Creates a `CompanyReview` with `is_approved = false` and redirects back to the
  company's show page with a flash message: "Tack! Din recension väntar på
  godkännande." (Thanks! Your review is awaiting approval.)
- The route carries Laravel's built-in `throttle` middleware (a modest limit,
  e.g. `throttle:5,1` — 5 submissions per minute per IP) as the only spam
  safeguard. No CAPTCHA — out of scope for this budget, matching the client's
  "reasonable scope" framing.
- The existing `resources/views/companies/show.blade.php`'s dead "Skriv ett
  omdöme" button is replaced with a real form. This is the only public-facing
  view change in this sub-project — rendering reviews (or any of the other five
  content types) attractively on the profile page is sub-project 3's job; this
  sub-project only needs the submission mechanism to exist so the admin
  moderation queue has something to moderate.
- Public queries only ever read through `approvedReviews()` — a pending or
  rejected review is never reachable from a public page under any URL.

## Testing

- One feature test per admin controller: create/store, edit/update, destroy
  (or approve, for reviews) — including an authorization check that the `admin`
  middleware actually blocks unauthenticated access, mirroring the pattern
  already used for `Admin\CompanyController`.
- Opening-hours/socials controllers get a test confirming the upsert-all-at-once
  behavior (submitting the edit form updates all 7 days / 4 platforms in one
  request, not just the ones present in that specific submission).
- A public review-submission feature test: submits a review, asserts it's
  created with `is_approved = false`, asserts it does NOT appear if the (still
  minimal, sub-project-3-deferred) public page were to list reviews today via
  `approvedReviews()`.
- Model-level tests for `Company::averageRatingAttribute` /
  `reviewsCountAttribute` (correct average, correct count, both ignoring
  unapproved reviews, both returning sensible defaults — `null` average, `0`
  count — when no approved reviews exist).

## Out of Scope (covered by later specs)

- Rendering opening hours / socials / FAQ / certifications / services /
  reviews attractively on the public company profile page (Premium Profile
  Redesign, sub-project 3)
- Any homepage or free-profile visual changes (sub-project 4)
- Pricing/category fields on services (not requested by the client)
- CAPTCHA or advanced anti-spam for review submission (not requested; basic
  rate-limiting only)
