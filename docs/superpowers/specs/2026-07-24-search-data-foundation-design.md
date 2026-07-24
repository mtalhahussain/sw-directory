# Search & Data Foundation — Design

Sub-project 1 of 4 in the Phase 2 redesign for Företagskatalogen.se (the other three —
Admin Panel Additions, Premium Profile Redesign, Homepage + Free Profile + Mobile —
are separate specs to follow). This sub-project covers only the backend: geocoding
data and the smarter, progressively-broadening search the client asked for.

## Background

Client feedback (Phase 2 brief) called smart search "probably the most important
part": searches like "Målare Västerås" should never return just a handful of exact
matches. The system should show exact matches first, then broaden — same
industry+city, premium companies in the industry, nearby cities, then wider region —
so users almost always see a substantial, still-relevant result set, and Premium
placement carries real value.

Current implementation (`app/Http/Controllers/CompanyController.php`) only supports a
single AND-query: FULLTEXT/org-number match on `company_name`, optional exact
`county` filter, optional exact `sni_code` (industry) filter. No city filtering is
exposed publicly, there is no geo/distance logic (`address_geography` is an unused
free-text column, not coordinates), and there is no fallback when a query returns
few or zero rows.

## Data Model

New migrations:

- `companies.latitude` — decimal(10,7), nullable, indexed
- `companies.longitude` — decimal(10,7), nullable, indexed
- `companies.email` — string, nullable (fixes an existing dead reference: the show
  view already reads `$company->email`, but the column was never added)
- New table `postal_code_coordinates`: `postal_code` (string, unique), `latitude`,
  `longitude` — seeded once from a free, public Sweden postal-code dataset
  (GeoNames.org or equivalent; one-time import, no ongoing API cost/key)

No new "region" or "nearby cities" mapping table — the existing `county` column
covers the widest broadening tier directly.

### Backfill

A one-time artisan command, `companies:geocode`, joins each company's `postal_code`
against `postal_code_coordinates` and fills `latitude`/`longitude`. Companies whose
postal code isn't in the lookup table are left with `null` coordinates (handled as
an edge case below, not an error).

`companies:geocode` is idempotent (only fills rows where `latitude` is still
`null`), so rather than hooking the lookup into `App\Imports\CompanyRowMapper`
itself, it is scheduled to run daily (`routes/console.php`). Future imports get
geocoded automatically within a day without touching the import pipeline.

No per-row geocoding API calls — this keeps the approach free and safe to run
against the full dataset regardless of size.

## Search Architecture

New `App\Services\CompanySearchService`, with `search(string $term, ?string $city,
?string $sniCode): array`, extracted out of the controller so the tier logic is
unit-testable in isolation.

### Tiers (evaluated in order; industry/`sni_code`, when given, is never dropped)

1. **Exact** — today's FULLTEXT/org-number match on `company_name`, plus exact
   `city` + `sni_code` filters when provided.
2. **Same industry + city** — drop the name-text constraint; match on `sni_code` +
   `city` only, surfacing non-exact-name companies in the same trade/city.
3. **Premium nationwide** — `is_premium = true` + same `sni_code`, no city/county
   restriction. This is the tier that gives Premium real, visible reach.
4. **Nearby cities (~25km)** — same `sni_code`; Haversine-distance query against
   `companies.latitude/longitude` vs. the searched city's postal centroid, radius
   25km; excludes companies already surfaced by tiers 1–2.
5. **Broaden further (same county)** — same `sni_code` + same `county`, no
   city/distance restriction.

After each tier, the running deduplicated count is checked; if it is `>= 10`, later
tiers are skipped (fixed threshold, matching the client's "almost never just a
handful" goal). Within every tier, the existing `prioritised()` scope
(`is_premium desc, priority_order, company_name`) still applies.

If no `sni_code` is supplied (plain free-text company-name search with no industry
context), tiers 2–5 are skipped entirely since their industry constraint has nothing
to anchor to — only tier 1 (name match) runs, preserving today's behavior for that
case.

### Output shape

```
[
  'tiers' => [
    ['key' => 'exact',     'title' => 'Målare i Västerås',          'companies' => Paginator],
    ['key' => 'same_city', 'title' => 'Fler målare i Västerås',      'companies' => Collection],
    ['key' => 'premium',   'title' => 'Premium-målare',              'companies' => Collection],
    ['key' => 'nearby',    'title' => 'Målare i närheten',            'companies' => Collection],
    ['key' => 'county',    'title' => 'Målare i Västmanlands län',    'companies' => Collection],
  ],
]
```

Only tiers that actually ran (i.e., were needed to reach the threshold) are present
in the array; empty/skipped tiers are omitted rather than rendered as empty
sections.

### Pagination

Only the first tier that satisfies the threshold (normally tier 1 or 2) is paginated
using the existing `paginate(20)`. Later broadening tiers (3/4/5) are supplementary,
fixed-size sections (limit ~12 each) with a "Visa fler" link to a dedicated
follow-up view using the same tier's params — mirroring the "Företag nära dig"
pattern already on the homepage reference design. Paginating across heterogeneous
tiers was considered and rejected as needlessly complex for a directory UX.

## Edge Cases

- **Company has no geocode match** (unmatched postal code): `latitude`/`longitude`
  stay `null`; it's simply excluded from tier 4 (distance) evaluation — no error.
- **Searched city has no geocode match**: tier 4 is skipped for that search; tiers
  1/2/3/5 proceed normally.
- **No `sni_code` given**: tiers 2–5 skipped, as noted above.
- **Duplicate companies across tiers**: deduplicated by `company_id`; a company
  keeps whichever tier it first appeared in.

## Testing

Dedicated feature tests for `CompanySearchService` (Pest/PHPUnit, whichever the
project already uses) covering, via factories with controlled city/county/premium/
distance/geocode combinations:

- Exact-match-only scenario (enough tier-1 results, no broadening)
- Threshold-triggered broadening into tier 2/3
- Premium-nationwide-boost scenario (premium company far outside the searched
  city/county still appears via tier 3)
- Nearby-cities distance boundary (just inside vs. just outside 25km)
- No-geocode fallback (company/city missing coordinates doesn't error, just skips
  tier 4)
- No-`sni_code` plain-text search (tiers 2–5 do not run)

## Out of Scope (covered by later specs)

- Any UI/view changes beyond the raw tier-labeled data shape returned by the
  service (homepage/search-results template redesign is its own sub-project)
- Admin panel changes
- Premium profile template
