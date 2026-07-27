# Search Tier Rework — Design

Follow-up to sub-project 1 (Search & Data Foundation,
`docs/superpowers/specs/2026-07-24-search-data-foundation-design.md`). This is not a
new sub-project — it's a revision of that sub-project's `CompanySearchService`
requested by the client after reviewing the original staged-search proposal.

## Background

Client feedback (verbatim, Phase 2 follow-up email): Premium companies should get
"even greater visibility" — visible not just in their own city but in nearby and
regional searches too — and the system should "almost never" show just a handful of
results, preferring hundreds of relevant companies whenever possible. Instead of "No
companies found," a thin/empty exact match should read "We couldn't find any exact
matches, but here are 387 relevant companies that might interest you."

The client gave an explicit tier order for a `Målare Västerås` example:

1. Premium companies in the same industry in Västerås
2. Exact matches in Västerås
3. Other companies in the same industry in Västerås
4. Premium companies in the same industry within 25 km
5. Other companies in the same industry within 25 km
6. Premium companies in the same industry within the same county/region
7. Other companies in the same industry within the same county/region
8. Premium companies in the same industry nationwide
9. Other relevant companies in the same industry nationwide

This changes two things from the original design: premium placement is promoted to
run *first* at every geography level (previously "premium nationwide" was a single
tier positioned after same-city broadening), and the broadening threshold is raised
substantially so "hundreds" is the normal outcome, not an edge case.

This spec revises `App\Services\CompanySearchService` only. No other part of
sub-project 1 (geocoding, `postal_code_coordinates`, the `companies:geocode` command)
changes.

## Tier Order & Semantics

Ten tiers, evaluated in this fixed order. Every tier is deduplicated against a
running `seenIds` set — a company appears exactly once, in the first tier it
qualifies for. A company that is both Premium and an exact match lands in
**city-premium**, not **exact** — Premium placement outranks organic exact match, per
the client's "even greater visibility" ask.

| # | Key | Filter |
|---|-----|--------|
| 1 | `city_premium` | `is_premium=true`, city (if given), industry (if given), county (if given) |
| 2 | `exact` | today's literal search-hit query (term/org-number + city + industry + county), unchanged semantics |
| 3 | `city_other` | same scope as `city_premium`, `is_premium=false` |
| 4 | `nearby_premium` | `is_premium=true`, within 25km of the searched city's centroid, industry optional |
| 5 | `nearby_other` | same scope as `nearby_premium`, `is_premium=false` |
| 6 | `county_premium` | `is_premium=true`, county (given directly, or derived from city, same derivation as today) |
| 7 | `county_other` | same scope as `county_premium`, `is_premium=false` |
| 8 | `nationwide_premium` | `is_premium=true`, industry only (today's existing "premium" tier, repositioned) |
| 9 | `nationwide_other` | same industry (if given), no geography constraint |
| 10 | `nationwide_any` | **fallback only** — no industry filter at all; runs only if the running total is still short of the threshold after `nationwide_other` |

A tier is skipped entirely (not rendered as an empty section) when it doesn't
structurally apply:

- `city_premium` / `exact` / `city_other` require `$city`.
- `nearby_premium` / `nearby_other` require `$city` **and** a resolvable geocoded
  centroid for it (same `cityCentroid()` logic as today; skipped if the city has no
  geocoded companies).
- `county_premium` / `county_other` require a county — either given directly by the
  user, or derivable from `$city` the same way the current `same_county` tier derives
  it.
- `nationwide_premium` / `nationwide_other` / `nationwide_any` always structurally
  apply (they're the final catch-all).

### Industry becomes optional throughout

Today, tiers 2–5 (in the old 5-tier model) run only if `$sniCode` is given, and a
plain name-only search skips all broadening. That gate is removed: broadening now
happens whenever the running total is thin, industry or not. Without an industry,
each tier simply drops the `sni_code` filter and matches on geography (and
`is_premium`) alone.

### An explicit `county` filter still constrains everything

If the caller passes `$county` directly (the existing "browse by county" filter,
distinct from a county *derived* from `$city`), it continues to constrain every tier,
including the nationwide ones — "nationwide" only means "no city/distance
restriction," not "ignore an explicit county filter."

## Broadening Threshold & Caps

- `BROADEN_THRESHOLD`: `10` → **`300`**. Tiers stop being evaluated once the running
  deduplicated total across processed tiers reaches this number. A well-served
  city-level search (city tiers alone produce 300+) never triggers nearby/county/
  nationwide queries.
- `TIER_LIMIT` (per-tier cap): `12` → **`50`**. Applies to every tier except `exact`,
  which keeps its own pagination (see below).
- `nationwide_any` (tier 10) only runs if the total after `nationwide_other` is still
  under `BROADEN_THRESHOLD`. It exists specifically for niche industries where even
  the full nationwide, industry-scoped pool doesn't reach hundreds — a real data
  floor, not a bug — so the client's "hundreds whenever possible" promise holds as
  literally as the actual dataset allows, without ever padding results with an
  industry-irrelevant company unless every industry-scoped avenue is exhausted.

A company that overflows one tier's 50-item cap is not lost — it remains eligible
(not yet in `seenIds`) for the next, broader tier of the same premium/other kind
(e.g. a premium company cut from `city_premium`'s cap can still surface in
`nearby_premium`).

## Friendly "No Exact Match" Message

If the `exact` tier is empty (zero rows) but any other tier produced results, the
service returns a message replacing the old "no results" state:

```
Ingen exakt träff, men här är {N} relevanta företag som kan intressera dig
```

where `{N}` is the combined deduplicated count across all non-`exact` tiers actually
returned. If `exact` has one or more results, no message is returned (the tiered
sections render normally, as today).

If literally every tier is empty (including `nationwide_any`), the message is
omitted — the view falls back to its existing genuine-zero-results state (this can
only happen with zero active companies in the database, since `nationwide_any` has
no filter at all beyond `active()`).

## Output Shape

```php
[
    'tiers' => [
        ['key' => 'city_premium', 'title' => '...', 'companies' => Collection],
        ['key' => 'exact', 'title' => '...', 'companies' => Paginator],
        ['key' => 'city_other', 'title' => '...', 'companies' => Collection],
        // ...only tiers that actually ran and returned ≥1 company...
    ],
    'no_exact_match_message' => ?string, // present only when exact is empty but others aren't
]
```

Same shape as today (`tiers` array of `{key, title, companies}`), plus the new
optional top-level message key. Empty/skipped tiers are omitted, same as today.

## Pagination & Layout

Unchanged from today's approach (already confirmed with the client's intent in the
original spec): each tier renders as its own labeled section. Only `exact` is
paginated (`paginate(20)`); every other tier is a single unpaginated block, now
capped at 50 instead of 12. With 9 non-exact tiers capped at 50 each, plus the
paginated `exact` tier, the combined total comfortably reaches the "hundreds" target
on any search with a genuinely broad-enough underlying dataset.

## Architecture

A data-driven tier-spec approach replaces the current hand-written if/else cascade:

- One query-building method per geography scope (`city`, `nearby`, `county`,
  `nationwide`), each accepting an `onlyPremium: bool` parameter and returning a
  `Builder`.
- A shared `runTier()` helper applies `active()`, the scope's filter, the
  `onlyPremium`/`!onlyPremium` split, `whereNotIn('id', $seenIds)`, `prioritised()`,
  and the tier cap, then marks results seen.
- The main `search()` method becomes a sequential list of `runTier()` calls in the
  fixed order above, splicing the (differently-shaped, paginated) `exact` query in
  after `city_premium`, and checking `hasEnough()` after each tier the same way
  today's code does.
- `nationwide_any` is the one tier with genuinely different shape (no industry
  filter, conditional on remaining need) and is called out explicitly rather than
  forced into the shared helper's signature if that adds more complexity than it
  removes.

This keeps the existing, already-tested sequential-dedup pattern (`seenIds`,
`markSeen()`, `hasEnough()`) and existing scopes (`active()`, `prioritised()`,
`geocoded()`) unchanged — only the tier list and the premium/other split are new.

## Edge Cases

- **No city given**: `city_premium`/`exact`/`city_other`/`nearby_premium`/
  `nearby_other` are all skipped; cascade starts effectively at `county_premium` (if
  a county was given directly) or `nationwide_premium`.
- **No industry given**: every tier drops its `sni_code` filter; geography and
  `is_premium` alone determine tier membership. `exact` becomes a pure name/org-number
  (+ city/county if given) match, same as today's behavior when no industry is
  selected.
- **Company has no geocode match**: excluded from `nearby_*` tiers only, same as
  today.
- **Searched city has no geocoded companies**: `nearby_premium`/`nearby_other`
  skipped for that search; all other tiers proceed normally.
- **Niche industry, thin nationwide pool**: `nationwide_any` fallback engages,
  described above.
- **A tier's premium half is empty but its other half isn't** (e.g. no premium
  painters in Västerås, but plenty of non-premium ones): `city_premium` section is
  simply omitted; `exact` and `city_other` still render.

## Testing Plan

Extends the existing `tests/Feature/CompanySearchServiceTest.php` (currently 16
tests covering the 5-tier model) rather than replacing it wholesale — most of it
carries forward, but not all of it unchanged:

**Carries forward as-is (just updated tier-key names, e.g. `same_city` →
`city_other`/`city_premium`):** the underlying scopes (`active()`, `prioritised()`,
`geocoded()`) and edge-case behaviors that don't depend on the threshold or the
industry-optional change — ungeocoded-company exclusion, "searched city has no
geocoded companies skips nearby," county-parameter scoping, org-number search,
short-word LIKE fallback.

**Must be rewritten, not just re-keyed, because this rework directly reverses their
asserted behavior:**
- `test_plain_name_search_without_industry_skips_all_broadening_tiers` currently
  asserts that broadening *never* happens without an industry. Under this spec,
  broadening happens regardless of industry — this test's premise is gone. Replace
  it with a test asserting the opposite: a thin plain-name-only search still
  broadens through the geography tiers.
- `test_does_not_broaden_when_exact_tier_already_meets_threshold`,
  `test_does_not_broaden_on_later_page_when_total_exact_matches_meet_threshold`,
  `test_stops_broadening_after_same_city_tier_meets_threshold`, and
  `test_full_cascade_reaches_county_tier_through_genuine_insufficiency_and_preserves_tier_order`
  all use fixture counts (10/12/25) calibrated against the old `BROADEN_THRESHOLD`
  of 10. Against the new threshold of 300, those same fixture counts would no longer
  trip (or would trip too early/late) the early-stop condition they're meant to
  test. Every one of these needs its fixture counts rescaled to the new threshold,
  not just its tier-key assertions updated.

**New tests needed for:**
- Tier order matches the full 10-tier sequence exactly (extends the full-cascade
  test above, rescaled).
- Premium company that would also match `exact` lands in `city_premium`, not
  `exact`.
- `nationwide_any` only engages when `nationwide_other` alone doesn't reach the
  threshold, and never engages otherwise.
- `no_exact_match_message` is present with the correct combined count when `exact`
  is empty and other tiers aren't; absent when `exact` has results; absent when every
  tier (including `nationwide_any`) is empty.

`tests/Feature/CompanySearchControllerTest.php` needs one new test: the friendly
message renders on the results page when applicable.
