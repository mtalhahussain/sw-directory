# Homepage + Free Profile + Mobile — Design

Sub-project 4 of 4 in the Phase 2 redesign for Företagskatalogen.se (Search & Data
Foundation, Admin Panel Additions, the search tier rework, and the Premium Profile
Redesign are all done). This is the final sub-project: it covers the homepage
landing content, the free/basic company profile, a sitewide navbar update, and
mobile-responsive polish on the pages this sub-project touches.

## Background

Client feedback (Phase 2 brief): the homepage needs strong "Sweden's smartest
business directory" messaging with a search-first layout, and the free/basic
company profile — untouched since before Phase 2 — needs the upsell treatment
shown in the client's reference mockups (`public/images/reference-images/home.jpeg`
and `free.jpeg`). Today, `/` simply redirects to `/foretag` (`companies.index`),
which renders a search form plus a landing-content branch when no query is active;
that landing content (three "intent" cards, browse-by-county, browse-by-industry)
predates the mockup and doesn't match it. The free profile
(`resources/views/companies/show.blade.php`) already renders more than the
mockup shows (financials, gallery, reviews) but is missing everything the mockup
adds around that core: upsell banners, a map, a share block, and a
similar-companies section. The navbar (`layouts/app.blade.php`) currently has no
links at all beyond the logo and language switcher, while the mockup shows a full
nav (Sök företag, Branscher, Om oss, För företag, Favoriter, Logga in).

## Scope Decisions

A few mockup elements and structural questions needed explicit decisions, made
during brainstorming:

- **Homepage structure**: no new dedicated homepage view/route. The redesigned
  landing content stays inside `companies.index`'s existing "no search" branch —
  `/` continues to redirect to `/foretag`, and `companies.index` keeps doing
  double duty as both the homepage and the search-results page.
- **Free profile's existing sections (financials, gallery, reviews)**: kept as-is.
  The free tier ends up with *more* sections than the mockup shows — the mockup's
  missing pieces (banners, map, share, similar companies) are added around the
  existing content rather than the free tier being stripped down to match the
  mockup exactly.
- **"Företag nära dig" (nearby) city source**: no geolocation infra exists in this
  codebase and none is being added. A hardcoded default city (Stockholm) is shown
  with a manual "Byt stad" link/dropdown that re-renders the section via a
  `nearby_city` query-string param. No browser geolocation API, no permission
  prompt.
- **"Premium-företag just nu" selection**: random rotation — 4 random active
  premium companies per page load, not a fixed "best-rated" set — so the spotlight
  rotates fairly across all premium customers rather than always favoring the same
  few.
- **Similar-companies matching** (free profile only): same
  `industry_classification` **and** same `city`, excluding the current company,
  limit 5, falling back to same-industry-any-city when fewer than 5 in-city
  matches exist. No new data model — reuses existing `Company` columns.
- **Share block** (free profile only): static Facebook/LinkedIn/`mailto:` links
  using the current page URL — no JS library, no share-count tracking. Not
  backported to the Premium template; that page was already shipped standalone in
  sub-project 3 and stays out of this sub-project's scope.
- **Navbar redesign**: in scope, even though it's sitewide, because it's shown in
  the homepage mockup and ties directly into the "strong messaging" goal. Real
  links are wired up; `Favoriter` and `Logga in` become styled placeholder links
  (`href="#"`) since no favorites system or public-user auth exists yet — adding
  either is out of scope here.
- **"Become Premium" CTA target**: no such destination exists anywhere in the
  codebase today (confirmed: no route, no seeded CMS page, no hardcoded slug).
  Rather than a mailto/contact-link stopgap, a proper CMS page is seeded using the
  existing `Page` model/admin panel — reusing infrastructure instead of adding a
  new one-off route.
- **Mobile-responsive polish**: scoped to the pages this sub-project actively
  touches — the homepage/landing content, the free profile, and the navbar. The
  Premium template (already built mobile-first in sub-project 3) and the admin
  panel are explicitly out of scope; this is not a sitewide mobile audit.

## Page Structure

### Navbar (`layouts/app.blade.php`, sitewide)

Real links replace the current empty nav:

| Label | Target |
|---|---|
| Sök företag | `route('companies.index')` |
| Branscher | `route('companies.index') . '#industries'` (the browse-by-industry block gains an `id="industries"` anchor target) |
| Om oss | `route('pages.show', 'om-oss')` (new seeded CMS page) |
| För företag (dropdown) | `route('pages.show', 'for-foretag')` (new seeded CMS page — the Premium pitch) |
| Favoriter | styled placeholder, `href="#"`, no functionality |
| Logga in | styled placeholder, `href="#"`, no functionality |

The existing mobile collapse (`navbar-toggler` / `#navMain`) is reused, not
rebuilt — verified to still work correctly once the new links are added.

### Homepage (`companies.index`'s "no search" branch)

Replaces the current three intent-cards + browse-by-county + browse-by-industry
content with, top to bottom:

1. **Hero band** — dark background (city-skyline image), "Sveriges smartaste
   företagskatalog" headline + subtext, the existing search form (`q` + industry
   select, restyled, same submit target and behavior), example-search pills
   (static links into `companies.index?q=...`), and a live stat line ("X+ företag
   i databasen" from `Company::active()->count()`, cached the same way as the
   existing `counties`/`industries` dropdown data).
2. **Popular searches** — a fixed grid of 10 industry shortcuts (icon + label),
   hardcoded content with new lang keys, each linking to
   `companies.index?industry=...`.
3. **Premium-företag just nu** — 4 random active premium companies
   (`Company::active()->where('is_premium', true)->inRandomOrder()->take(4)`,
   uncached — the premium subset is small enough that per-request random
   ordering is cheap).
4. **Företag nära dig** — default city `Stockholm` (or `?nearby_city=` if
   present), with per-shortcut-industry counts for that city
   (`Company::active()->where('city', $city)->where('industry_classification',
   ...)->count()`), plus a "Byt stad" control that re-submits the `nearby_city`
   param.
5. **Browse by county** / **browse by industry** — existing data (`$counties`,
   `$industries`), restyled to the mockup's 2-row icon-grid look; no data-layer
   change.
6. **Bottom CTA banner** — "Bli premium och få fler kunder" →
   `route('pages.show', 'for-foretag')`.

The search-results branch (`$isSearching === true`) is unchanged by this
sub-project.

### Free profile (`resources/views/companies/show.blade.php`)

Existing sections (header card, financials, gallery, reviews, contact sidebar)
are untouched. Added around them:

1. **Top upsell banner** (below the header card) — "Detta är en grundläggande
   företagsprofil. Vill du synas mer? Uppgradera till Premium..." + "Läs mer om
   Premium" button → `for-foretag` page.
2. **Kategorier card** — a single pill badge from `industry_description`,
   presentation-only, sits near the existing contact list in the right column.
3. **Hitta hit (map)** — extracted from the Premium template into a shared
   partial (`companies/partials/_map.blade.php`: address text + Google Maps
   Embed iframe using `full_address`), included on both tiers.
4. **Dela företaget (share)** — new partial
   (`companies/partials/_share.blade.php`): static Facebook/LinkedIn/`mailto:`
   links using the current page URL. Free tier only.
5. **Liknande företag (similar companies)** — up to 5 companies matched by
   `industry_classification` + `city` (same-industry-any-city fallback if fewer
   than 5 in-city matches), excluding the current company. Computed in
   `CompanyController::show` and passed to the view.
6. **Bottom upsell banner** — "Vill du synas mer? Uppgradera till Premium och få
   fler besökare..." + button → `for-foretag` page.

`CompanyController::show`'s existing template-selection logic
(`$company->is_premium ? 'companies.show-premium' : 'companies.show'`) is
unchanged — free companies still render this file, just enriched.

## New Content: CMS Pages

A new `database/seeders/PageSeeder.php` (registered in `DatabaseSeeder`) creates
two `pages` rows via `firstOrCreate(['slug' => ...], [...])` (idempotent — safe to
re-run, and safe if either slug already exists in production):

- `for-foretag` — title "För företag", `footer` flag on (also appears in the
  existing dynamic footer loop), `published = true`, body = Premium pitch copy.
- `om-oss` — title "Om oss", `footer` flag on, `published = true`, placeholder
  "about us" copy.

Both render through the existing generic `PageController::show()` /
`pages/show.blade.php` — no new controller or route needed. Content is
admin-editable afterward through the existing `/admin/pages` panel.

## Backend Changes

- **`CompanyController::index`**: adds `$companiesCount` (cached total, same
  pattern as `$counties`/`$industries`); when `!$isSearching`, adds
  `$premiumSpotlight` (4 random active premium companies) and `$nearbyCity` +
  `$nearbyCounts` (from `$request->input('nearby_city', 'Stockholm')`).
- **`CompanyController::show`**: adds `$similar` (up to 5 matched companies, per
  the matching rule above), passed to `companies.show`.
- **Shared partial** `companies/partials/_map.blade.php`: extracted from
  `show-premium.blade.php`'s existing map block (no behavior change to the
  Premium page — same iframe, same `full_address`, same
  `config('services.google_maps.embed_key')` guard), now included by both
  templates.
- **New partial** `companies/partials/_share.blade.php`: static share links,
  free-tier only.
- **Lang keys**: new entries in both `lang/sv/companies.php` and
  `lang/en/companies.php` for all new homepage/free-profile copy (popular-search
  labels, nearby-section labels, banner copy, share/similar-companies headings),
  following the existing snake_case convention in that file.

## Mobile-Responsive Polish

Scoped to the pages this sub-project touches — homepage/landing content, free
profile, and navbar (Premium template and admin panel excluded, per Scope
Decisions):

- Hero band headline/search bar/example pills stack and stay legible at narrow
  widths.
- Popular-searches and browse-by-industry icon grids drop to 2 columns below
  `md` instead of overflowing.
- Premium-spotlight and nearby-you cards stack to a single column below `md`.
- Free profile's new blocks (banners, map, share row, similar-companies cards)
  confirmed to stack cleanly within the existing `col-lg-8`/`col-lg-4` split.
- Navbar collapse (existing Bootstrap `navbar-toggler`) confirmed still functions
  correctly with the new links/dropdown added.

No new CSS framework or breakpoint system — same Bootstrap 5 grid already used
throughout the app.

## Testing Plan

- Feature test: homepage (`/foretag`, no query params) renders popular-searches,
  premium spotlight (when premium companies exist in the test DB), nearby-city
  counts, and the browse blocks.
- Feature test: `?nearby_city=X` changes the displayed city name and its
  per-industry counts.
- Feature test: free profile renders the top/bottom upsell banners, Kategorier
  card, and share block; a premium company's profile (separate template,
  untouched) does not render these.
- Feature test: similar-companies — asserts same-industry+same-city matches are
  returned, the current company is excluded, and the same-industry-any-city
  fallback engages when fewer than 5 in-city matches exist.
- Feature test: `for-foretag` and `om-oss` resolve via `pages.show`; running
  `PageSeeder` twice does not create duplicate rows.
- No new JS tests — no new JS is introduced (share links and nav links are plain
  anchors, same conventions as the rest of the app).

## Deployment Note

Every new CTA this sub-project adds — the navbar's "Om oss"/"För företag" links,
both free-profile upsell banners, and the homepage bottom banner — links to a CMS
page seeded by `PageSeeder` (Task 1). `PageController::show()` uses `firstOrFail()`,
so on any environment where that seeder hasn't been run, all of those links 404.
**Run `php artisan db:seed` (or `php artisan db:seed --class=Database\Seeders\PageSeeder`)
after deploying this sub-project**, before or immediately after the deploy — it's
idempotent (`firstOrCreate`), safe to run multiple times, and won't duplicate the
existing admin user or pages.

## Non-Goals (explicitly out of scope, restated for clarity)

- A new dedicated homepage route/view separate from `companies.index`.
- Stripping financials/gallery from the free profile to match the mockup exactly.
- Browser geolocation for the "nearby" section.
- Favorites system or public-user authentication (the navbar links are
  placeholders only).
- Share block or similar-companies section on the Premium template.
- Sitewide mobile audit — Premium template and admin panel are unaffected by this
  sub-project's mobile-polish work.
