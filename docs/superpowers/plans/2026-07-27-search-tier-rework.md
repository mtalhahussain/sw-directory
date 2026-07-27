# Search Tier Rework Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rework `App\Services\CompanySearchService`'s tier cascade so Premium companies rank first at every geography level (city → nearby → county → nationwide), broadening happens regardless of whether an industry was selected, the broadening target rises so searches routinely surface hundreds of companies, and a thin/empty exact match shows a friendly "here are N relevant companies" message instead of "no results."

**Architecture:** Per `docs/superpowers/specs/2026-07-27-search-tier-rework-design.md` — a 10-tier sequential cascade (`city_premium → exact → city_other → nearby_premium → nearby_other → county_premium → county_other → nationwide_premium → nationwide_other → nationwide_any`), deduplicated via a running `seenIds` set, with an early-stop threshold. Only `CompanySearchService`, `CompanyController::index`, and `resources/views/companies/index.blade.php` change — no schema/migration changes.

**Tech Stack:** Laravel 12, PHPUnit + SQLite (tests), existing `Company` model scopes (`active()`, `prioritised()`, `geocoded()`).

---

### Task 1: Raise broadening threshold and per-tier cap

**Files:**
- Modify: `app/Services/CompanySearchService.php:11-12`
- Modify: `tests/Feature/CompanySearchServiceTest.php`

This is a standalone, low-risk numeric change: `BROADEN_THRESHOLD` 10→300, `TIER_LIMIT` 12→50. Three existing tests have fixture counts calibrated against the old threshold of 10 and need rescaling to still test the same *property* (stops broadening once "enough" is found) against the new threshold of 300. Tier keys/order are untouched in this task — that's Task 2.

- [ ] **Step 1: Update the three threshold-calibrated tests**

In `tests/Feature/CompanySearchServiceTest.php`, replace these three test methods with the versions below (only the fixture counts/assertions inside each method change — everything else in the file stays as-is for this task):

```php
    public function test_does_not_broaden_when_exact_tier_already_meets_threshold(): void
    {
        Company::factory()->count(300)->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('same_city', $keys);
    }

    public function test_does_not_broaden_on_later_page_when_total_exact_matches_meet_threshold(): void
    {
        Company::factory()->count(305)->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341', page: 2);

        $this->assertCount(20, $result['tiers'][0]['companies']->items());
        $this->assertEquals(305, $result['tiers'][0]['companies']->total());

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('same_city', $keys);
    }

    public function test_stops_broadening_after_same_city_tier_meets_threshold(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        Company::factory()->count(300)->create([
            'company_name' => 'Västerås Måleri & Tapetsering AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertContains('same_city', $keys);
        $this->assertNotContains('premium', $keys);
        $this->assertNotContains('nearby', $keys);
    }
```

(`test_full_cascade_reaches_county_tier_through_genuine_insufficiency_and_preserves_tier_order` and every other test in the file are unaffected here — their fixture counts, e.g. 1/2/1/1/1, are already far below 300 and don't need changing.)

- [ ] **Step 2: Run the full test file to verify it fails**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: the three tests above FAIL (they now create 300/305 companies but the service still stops broadening at the old threshold of 10, so e.g. `same_city` never even gets a chance to be asserted absent/present the way the new counts imply — concretely, `test_stops_broadening_after_same_city_tier_meets_threshold` will still pass by coincidence since old threshold=10 is also met by 300 same-city companies, but `test_does_not_broaden_on_later_page_when_total_exact_matches_meet_threshold` will fail because it now expects a full 20-item page 2, which requires ≥40 total items but the old code path is unaffected by count — reread the actual failure output and confirm at least one test fails before proceeding). If all three unexpectedly pass already, double check you actually changed the fixture counts as shown above, not the constants yet.

- [ ] **Step 3: Raise the constants**

In `app/Services/CompanySearchService.php`, change:

```php
    private const BROADEN_THRESHOLD = 10;
    private const TIER_LIMIT = 12;
```

to:

```php
    private const BROADEN_THRESHOLD = 300;
    private const TIER_LIMIT = 50;
```

- [ ] **Step 4: Run the full test suite to verify it passes**

Run: `php artisan test`
Expected: all pass (same baseline as before this task — no regressions).

- [ ] **Step 5: Commit**

```bash
git add app/Services/CompanySearchService.php tests/Feature/CompanySearchServiceTest.php
git commit -m "feat: raise search broadening threshold and per-tier cap"
```

---

### Task 2: Rework the tier cascade — premium-first at every geography level

**Files:**
- Modify: `app/Services/CompanySearchService.php` (full rewrite of the `search()` method and its private helpers)
- Modify: `tests/Feature/CompanySearchServiceTest.php` (full rewrite)

This is the core of the rework: 10 tiers in the new order, industry becomes optional everywhere, Premium companies are excluded from "-other" tiers and outrank an organic exact match, and the service returns a friendly `no_exact_match_message` when the `exact` tier is empty but broadening found results. Per the design spec's `Architecture` section: one query-building closure per geography scope, a shared `runTier()` helper that applies the `is_premium` split, dedup, and cap, plus a `finalize()` helper that builds the final return array including the message.

- [ ] **Step 1: Replace the entire test file with the rewritten version**

Replace the full contents of `tests/Feature/CompanySearchServiceTest.php` with:

```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Services\CompanySearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private CompanySearchService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CompanySearchService();
    }

    public function test_exact_tier_matches_by_name_city_and_industry(): void
    {
        $match = Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Uppsala',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $this->assertCount(1, $result['tiers'][0]['companies']);
        $this->assertEquals($match->id, $result['tiers'][0]['companies']->first()->id);
        $this->assertEquals('exact', $result['tiers'][0]['key']);
    }

    public function test_org_number_search_still_works(): void
    {
        $company = Company::factory()->create(['organization_number' => '5567891234']);

        $result = $this->service->search('5567891234', null, null);

        $this->assertCount(1, $result['tiers'][0]['companies']);
        $this->assertEquals($company->id, $result['tiers'][0]['companies']->first()->id);
    }

    public function test_short_word_names_fall_back_to_like_match(): void
    {
        $company = Company::factory()->create(['company_name' => 'S.B Kungsbacka AB']);

        $result = $this->service->search('S.B Kungsbacka', null, null);

        $this->assertCount(1, $result['tiers'][0]['companies']);
        $this->assertEquals($company->id, $result['tiers'][0]['companies']->first()->id);
    }

    public function test_broadens_to_city_other_when_exact_tier_is_thin(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $sameCityDifferentName = Company::factory()->create([
            'company_name' => 'Västerås Måleri & Tapetsering AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertContains('city_other', $keys);

        $cityOtherTier = collect($result['tiers'])->firstWhere('key', 'city_other');
        $this->assertTrue($cityOtherTier['companies']->contains('id', $sameCityDifferentName->id));
    }

    public function test_does_not_broaden_when_exact_tier_already_meets_threshold(): void
    {
        Company::factory()->count(300)->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('city_other', $keys);
        $this->assertNotContains('nationwide_any', $keys);
    }

    public function test_does_not_broaden_on_later_page_when_total_exact_matches_meet_threshold(): void
    {
        Company::factory()->count(305)->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341', page: 2);

        $this->assertCount(20, $result['tiers'][0]['companies']->items());
        $this->assertEquals(305, $result['tiers'][0]['companies']->total());

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('city_other', $keys);
    }

    public function test_broadens_to_nationwide_premium(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $premiumElsewhere = Company::factory()->premium()->create([
            'company_name' => 'Rikstäckande Måleri AB',
            'city'         => 'Malmö',
            'county'       => 'Skåne län',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $premiumTier = collect($result['tiers'])->firstWhere('key', 'nationwide_premium');
        $this->assertNotNull($premiumTier);
        $this->assertTrue($premiumTier['companies']->contains('id', $premiumElsewhere->id));
    }

    public function test_stops_broadening_after_city_other_tier_meets_threshold(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        Company::factory()->count(300)->create([
            'company_name' => 'Västerås Måleri & Tapetsering AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertContains('city_other', $keys);
        $this->assertNotContains('nearby_premium', $keys);
        $this->assertNotContains('nearby_other', $keys);
        $this->assertNotContains('nationwide_premium', $keys);
    }

    public function test_broadens_to_nearby_cities_within_25km(): void
    {
        // Västerås centroid ~ (59.6099, 16.5448)
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
            'latitude'     => 59.6099,
            'longitude'    => 16.5448,
        ]);

        // Hallstahammar is ~15km from Västerås — should appear
        $nearby = Company::factory()->create([
            'company_name' => 'Hallsta Måleri AB',
            'city'         => 'Hallstahammar',
            'sni_code'     => '43341',
            'latitude'     => 59.6167,
            'longitude'    => 16.2167,
        ]);

        // Stockholm is ~100km from Västerås — should NOT appear
        $farAway = Company::factory()->create([
            'company_name' => 'Stockholms Måleri AB',
            'city'         => 'Stockholm',
            'sni_code'     => '43341',
            'latitude'     => 59.3293,
            'longitude'    => 18.0686,
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $nearbyTier = collect($result['tiers'])->firstWhere('key', 'nearby_other');
        $this->assertNotNull($nearbyTier);
        $this->assertTrue($nearbyTier['companies']->contains('id', $nearby->id));
        $this->assertFalse($nearbyTier['companies']->contains('id', $farAway->id));
    }

    public function test_broadens_to_same_county_as_last_resort(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $sameCounty = Company::factory()->create([
            'company_name' => 'Sala Måleri AB',
            'city'         => 'Sala',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $countyTier = collect($result['tiers'])->firstWhere('key', 'county_other');
        $this->assertNotNull($countyTier);
        $this->assertTrue($countyTier['companies']->contains('id', $sameCounty->id));
    }

    public function test_thin_plain_name_search_without_industry_or_city_still_broadens_nationwide(): void
    {
        Company::factory()->create(['company_name' => 'Unikt Företagsnamn AB']);

        $otherCompany = Company::factory()->create(['company_name' => 'Ett Helt Annat Måleri AB']);

        $result = $this->service->search('Unikt Företagsnamn', null, null);

        $keys = array_column($result['tiers'], 'key');
        $this->assertContains('nationwide_other', $keys);

        $nationwideOtherTier = collect($result['tiers'])->firstWhere('key', 'nationwide_other');
        $this->assertTrue($nationwideOtherTier['companies']->contains('id', $otherCompany->id));
    }

    public function test_search_without_city_skips_city_and_nearby_tiers(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', null, '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('city_premium', $keys);
        $this->assertNotContains('city_other', $keys);
        $this->assertNotContains('nearby_premium', $keys);
        $this->assertNotContains('nearby_other', $keys);
    }

    public function test_ungeocoded_company_is_excluded_from_nearby_tier_without_error(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
            'latitude'     => 59.6099,
            'longitude'    => 16.5448,
        ]);

        // Geocoded, within range — should genuinely populate the nearby tier
        $geocodedNearby = Company::factory()->create([
            'company_name' => 'Hallsta Måleri AB',
            'city'         => 'Hallstahammar',
            'sni_code'     => '43341',
            'latitude'     => 59.6167,
            'longitude'    => 16.2167,
        ]);

        // Same industry, different city, but never geocoded — must not appear anywhere, must not error
        $ungeocoded = Company::factory()->create([
            'company_name' => 'Okänd Placering Måleri AB',
            'city'         => 'Enköping',
            'sni_code'     => '43341',
            'latitude'     => null,
            'longitude'    => null,
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $nearbyTier = collect($result['tiers'])->firstWhere('key', 'nearby_other');
        $this->assertNotNull($nearbyTier, 'nearby_other tier should be populated by the geocoded company');
        $this->assertTrue($nearbyTier['companies']->contains('id', $geocodedNearby->id));
        $this->assertFalse($nearbyTier['companies']->contains('id', $ungeocoded->id));
    }

    public function test_full_cascade_reaches_nationwide_other_through_genuine_insufficiency_and_preserves_tier_order(): void
    {
        // city_premium: 1 premium company, same city+industry.
        $cityPremium = Company::factory()->premium()->create([
            'company_name' => 'Västerås Elit Måleri AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        // exact: 1 match — well under BROADEN_THRESHOLD (300), so cascade continues.
        // Geocoded so a nearby-city centroid can be computed from it.
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
            'latitude'     => 59.6099,
            'longitude'    => 16.5448,
        ]);

        // city_other: 2 companies, same city + industry, different name, not premium.
        $sameCity1 = Company::factory()->create([
            'company_name' => 'Västerås Måleri & Tapetsering AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $sameCity2 = Company::factory()->create([
            'company_name' => 'Västerås Färg AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        // nearby_premium: 1 premium company within 25km, different city.
        $nearbyPremium = Company::factory()->premium()->create([
            'company_name' => 'Hallsta Elit Måleri AB',
            'city'         => 'Hallstahammar',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
            'latitude'     => 59.6167,
            'longitude'    => 16.2167,
        ]);

        // nearby_other: 1 non-premium company within 25km, different city.
        $nearbyOther = Company::factory()->create([
            'company_name' => 'Hallsta Måleri AB',
            'city'         => 'Hallstahammar',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
            'latitude'     => 59.6167,
            'longitude'    => 16.2167,
        ]);

        // county_premium: 1 premium company, same county, different city, not geocoded
        // (so it can't accidentally be picked up by the nearby tier).
        $countyPremium = Company::factory()->premium()->create([
            'company_name' => 'Sala Elit Måleri AB',
            'city'         => 'Sala',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        // county_other: 1 non-premium company, same county, different city.
        $countyOther = Company::factory()->create([
            'company_name' => 'Sala Måleri AB',
            'city'         => 'Sala',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        // nationwide_premium: 1 premium company, different county entirely.
        $nationwidePremium = Company::factory()->premium()->create([
            'company_name' => 'Rikstäckande Elit Måleri AB',
            'city'         => 'Malmö',
            'county'       => 'Skåne län',
            'sni_code'     => '43341',
        ]);

        // nationwide_other: 1 non-premium company, different county entirely.
        $nationwideOther = Company::factory()->create([
            'company_name' => 'Rikstäckande Måleri AB',
            'city'         => 'Göteborg',
            'county'       => 'Västra Götalands län',
            'sni_code'     => '43341',
        ]);

        // Running total across every tier stays at 10 — nowhere near the 300 threshold at
        // any gate — so the cascade must genuinely reach nationwide_other, and
        // nationwide_any must NOT engage (every company created here is already seen, and
        // no other company exists in this test's isolated database).
        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertEquals([
            'city_premium', 'exact', 'city_other',
            'nearby_premium', 'nearby_other',
            'county_premium', 'county_other',
            'nationwide_premium', 'nationwide_other',
        ], $keys);

        $tiersByKey = collect($result['tiers'])->keyBy('key');

        $this->assertTrue($tiersByKey['city_premium']['companies']->contains('id', $cityPremium->id));
        $this->assertTrue($tiersByKey['city_other']['companies']->contains('id', $sameCity1->id));
        $this->assertTrue($tiersByKey['city_other']['companies']->contains('id', $sameCity2->id));
        $this->assertTrue($tiersByKey['nearby_premium']['companies']->contains('id', $nearbyPremium->id));
        $this->assertTrue($tiersByKey['nearby_other']['companies']->contains('id', $nearbyOther->id));
        $this->assertTrue($tiersByKey['county_premium']['companies']->contains('id', $countyPremium->id));
        $this->assertTrue($tiersByKey['county_other']['companies']->contains('id', $countyOther->id));
        $this->assertTrue($tiersByKey['nationwide_premium']['companies']->contains('id', $nationwidePremium->id));
        $this->assertTrue($tiersByKey['nationwide_other']['companies']->contains('id', $nationwideOther->id));
    }

    public function test_searched_city_with_no_geocoded_companies_skips_nearby_tier(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
            'latitude'     => null,
            'longitude'    => null,
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('nearby_premium', $keys);
        $this->assertNotContains('nearby_other', $keys);
    }

    public function test_county_parameter_scopes_results_to_that_county(): void
    {
        $inCounty = Company::factory()->create([
            'company_name' => 'Alpha Bygg AB',
            'county'       => 'Stockholms län',
        ]);

        $outsideCounty = Company::factory()->create([
            'company_name' => 'Alpha Bygg Norr AB',
            'county'       => 'Norrbottens län',
        ]);

        $result = $this->service->search('Alpha', null, null, 1, 'Stockholms län');

        $ids = $result['tiers'][0]['companies']->pluck('id');
        $this->assertTrue($ids->contains($inCounty->id));
        $this->assertFalse($ids->contains($outsideCounty->id));
    }

    public function test_premium_company_matching_exact_criteria_lands_in_city_premium_not_exact(): void
    {
        $premiumExactMatch = Company::factory()->premium()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $tiersByKey = collect($result['tiers'])->keyBy('key');

        $this->assertTrue($tiersByKey['city_premium']['companies']->contains('id', $premiumExactMatch->id));

        $exactIds = collect($tiersByKey['exact']['companies']->items())->pluck('id');
        $this->assertFalse($exactIds->contains($premiumExactMatch->id));
        $this->assertEquals(0, $tiersByKey['exact']['companies']->total());
    }

    public function test_nationwide_any_fallback_only_engages_when_still_short_of_threshold(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'sni_code'     => '99999',
        ]);

        $unrelatedIndustryCompany = Company::factory()->create([
            'company_name' => 'Helt Orelaterat Bolag AB',
            'sni_code'     => '12345',
        ]);

        $result = $this->service->search('Anders Måleri', null, '99999');

        $keys = array_column($result['tiers'], 'key');
        $this->assertContains('nationwide_any', $keys);

        $anyTier = collect($result['tiers'])->firstWhere('key', 'nationwide_any');
        $this->assertTrue($anyTier['companies']->contains('id', $unrelatedIndustryCompany->id));
    }

    public function test_no_exact_match_message_present_with_correct_count_when_exact_is_empty(): void
    {
        Company::factory()->create([
            'company_name' => 'Helt Annat Namn AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Ett Namn Som Inte Finns', 'Västerås', '43341');

        $this->assertNotNull($result['no_exact_match_message']);
        $this->assertStringContainsString('1 relevanta företag', $result['no_exact_match_message']);
    }

    public function test_no_exact_match_message_absent_when_exact_has_results(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $this->assertNull($result['no_exact_match_message']);
    }

    public function test_no_exact_match_message_absent_when_every_tier_is_empty(): void
    {
        $result = $this->service->search('Ett Namn Som Definitivt Inte Finns XYZ', null, null);

        $this->assertNull($result['no_exact_match_message']);
    }
}
```

- [ ] **Step 2: Run the full test file to verify it fails**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: FAIL — most tests reference tier keys (`city_premium`, `city_other`, `nearby_premium`, etc.) and the `no_exact_match_message` array key that don't exist in the current implementation yet.

- [ ] **Step 3: Rewrite the service**

Replace the full contents of `app/Services/CompanySearchService.php` with:

```php
<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CompanySearchService
{
    private const BROADEN_THRESHOLD = 300;
    private const TIER_LIMIT = 50;
    private const NEARBY_RADIUS_KM = 25;

    public function search(string $term = '', ?string $city = null, ?string $sniCode = null, int $page = 1, ?string $county = null): array
    {
        $term    = trim($term);
        $seenIds = [];
        $tiers   = [];

        if ($city) {
            $cityPremium = $this->runTier($seenIds, true, function (Builder $q) use ($city, $sniCode, $county) {
                $q->where('city', $city);
                if ($sniCode) {
                    $q->where('sni_code', $sniCode);
                }
                if ($county) {
                    $q->where('county', $county);
                }
            });

            if ($cityPremium->isNotEmpty()) {
                $this->markSeen($seenIds, $cityPremium);
                $tiers[] = ['key' => 'city_premium', 'title' => "Premium-företag i {$city}", 'companies' => $cityPremium];
            }
        }

        $exact = $this->baseQuery($term, $city, $sniCode, $county)
            ->whereNotIn('id', array_keys($seenIds))
            ->prioritised()
            ->paginate(20, ['*'], 'page', $page);

        $tiers[] = ['key' => 'exact', 'title' => $this->exactTitle($sniCode, $city), 'companies' => $exact];

        $totalAfterExact = count($seenIds) + $exact->total();
        $this->markSeen($seenIds, $exact->items());

        if ($this->hasEnough($totalAfterExact)) {
            return $this->finalize($tiers);
        }

        if ($city) {
            $cityOther = $this->runTier($seenIds, false, function (Builder $q) use ($city, $sniCode, $county) {
                $q->where('city', $city);
                if ($sniCode) {
                    $q->where('sni_code', $sniCode);
                }
                if ($county) {
                    $q->where('county', $county);
                }
            });

            if ($cityOther->isNotEmpty()) {
                $this->markSeen($seenIds, $cityOther);
                $tiers[] = ['key' => 'city_other', 'title' => "Fler företag i {$city}", 'companies' => $cityOther];
            }

            if ($this->hasEnough(count($seenIds))) {
                return $this->finalize($tiers);
            }
        }

        if ($city) {
            $centroid = $this->cityCentroid($city);

            if ($centroid) {
                foreach ([true, false] as $onlyPremium) {
                    $nearby = $this->runNearbyTier($seenIds, $onlyPremium, $centroid, $city, $sniCode, $county);

                    if ($nearby->isNotEmpty()) {
                        $this->markSeen($seenIds, $nearby);
                        $tiers[] = [
                            'key'       => $onlyPremium ? 'nearby_premium' : 'nearby_other',
                            'title'     => $onlyPremium ? 'Premium-företag i närheten' : 'Företag i närheten',
                            'companies' => $nearby,
                        ];
                    }

                    if ($this->hasEnough(count($seenIds))) {
                        return $this->finalize($tiers);
                    }
                }
            }
        }

        $resolvedCounty = $county;
        if (! $resolvedCounty && $city) {
            $resolvedCounty = Company::active()->where('city', $city)->whereNotNull('county')->orderBy('county')->value('county');
        }

        if ($resolvedCounty) {
            foreach ([true, false] as $onlyPremium) {
                $countyTier = $this->runTier($seenIds, $onlyPremium, function (Builder $q) use ($resolvedCounty, $sniCode) {
                    $q->where('county', $resolvedCounty);
                    if ($sniCode) {
                        $q->where('sni_code', $sniCode);
                    }
                });

                if ($countyTier->isNotEmpty()) {
                    $this->markSeen($seenIds, $countyTier);
                    $tiers[] = [
                        'key'       => $onlyPremium ? 'county_premium' : 'county_other',
                        'title'     => $onlyPremium ? "Premium-företag i {$resolvedCounty}" : "Företag i {$resolvedCounty}",
                        'companies' => $countyTier,
                    ];
                }

                if ($this->hasEnough(count($seenIds))) {
                    return $this->finalize($tiers);
                }
            }
        }

        foreach ([true, false] as $onlyPremium) {
            $nationwide = $this->runTier($seenIds, $onlyPremium, function (Builder $q) use ($sniCode, $county) {
                if ($sniCode) {
                    $q->where('sni_code', $sniCode);
                }
                if ($county) {
                    $q->where('county', $county);
                }
            });

            if ($nationwide->isNotEmpty()) {
                $this->markSeen($seenIds, $nationwide);
                $tiers[] = [
                    'key'       => $onlyPremium ? 'nationwide_premium' : 'nationwide_other',
                    'title'     => $onlyPremium ? 'Premium-företag i hela landet' : 'Fler företag i hela landet',
                    'companies' => $nationwide,
                ];
            }

            if ($this->hasEnough(count($seenIds))) {
                return $this->finalize($tiers);
            }
        }

        $any = Company::active()
            ->when($county, fn (Builder $q) => $q->where('county', $county))
            ->whereNotIn('id', array_keys($seenIds))
            ->prioritised()
            ->limit(self::TIER_LIMIT)
            ->get();

        if ($any->isNotEmpty()) {
            $this->markSeen($seenIds, $any);
            $tiers[] = ['key' => 'nationwide_any', 'title' => 'Andra företag som kan intressera dig', 'companies' => $any];
        }

        return $this->finalize($tiers);
    }

    private function runTier(array $seenIds, bool $onlyPremium, \Closure $applyScope): Collection
    {
        $query = Company::active()->where('is_premium', $onlyPremium);
        $applyScope($query);

        return $query
            ->whereNotIn('id', array_keys($seenIds))
            ->prioritised()
            ->limit(self::TIER_LIMIT)
            ->get();
    }

    private function runNearbyTier(array $seenIds, bool $onlyPremium, array $centroid, string $city, ?string $sniCode, ?string $county): Collection
    {
        [$latMin, $latMax, $lngMin, $lngMax] = $this->boundingBox($centroid['lat'], $centroid['lng'], self::NEARBY_RADIUS_KM);

        $query = Company::active()
            ->where('is_premium', $onlyPremium)
            ->where('city', '!=', $city)
            ->whereNotIn('id', array_keys($seenIds))
            ->whereBetween('latitude', [$latMin, $latMax])
            ->whereBetween('longitude', [$lngMin, $lngMax]);

        if ($sniCode) {
            $query->where('sni_code', $sniCode);
        }

        if ($county) {
            $query->where('county', $county);
        }

        return $query
            ->prioritised()
            ->limit(500)
            ->get()
            ->filter(fn ($c) => $this->distanceKm(
                $centroid['lat'],
                $centroid['lng'],
                (float) $c->latitude,
                (float) $c->longitude
            ) <= self::NEARBY_RADIUS_KM)
            ->take(self::TIER_LIMIT)
            ->values();
    }

    private function finalize(array $tiers): array
    {
        $exactTier  = collect($tiers)->firstWhere('key', 'exact');
        $exactEmpty = ! $exactTier || $exactTier['companies']->total() === 0;

        $message = null;

        if ($exactEmpty) {
            $otherCount = collect($tiers)
                ->reject(fn ($t) => $t['key'] === 'exact')
                ->sum(fn ($t) => $t['companies']->count());

            if ($otherCount > 0) {
                $message = "Ingen exakt träff, men här är {$otherCount} relevanta företag som kan intressera dig";
            }
        }

        return ['tiers' => $tiers, 'no_exact_match_message' => $message];
    }

    private function hasEnough(int $totalMatched): bool
    {
        return $totalMatched >= self::BROADEN_THRESHOLD;
    }

    private function cityCentroid(string $city): ?array
    {
        return Cache::remember("companies:city-centroid:{$city}", 3600, function () use ($city) {
            $row = Company::where('city', $city)->geocoded()
                ->selectRaw('AVG(latitude) as lat, AVG(longitude) as lng')
                ->first();

            if (! $row || $row->lat === null) {
                return null;
            }

            return ['lat' => (float) $row->lat, 'lng' => (float) $row->lng];
        });
    }

    private function boundingBox(float $lat, float $lng, float $radiusKm): array
    {
        $latDelta = $radiusKm / 111.0;
        $lngDelta = $radiusKm / (111.0 * max(cos(deg2rad($lat)), 0.000001));

        return [$lat - $latDelta, $lat + $latDelta, $lng - $lngDelta, $lng + $lngDelta];
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadiusKm * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function baseQuery(string $term, ?string $city, ?string $sniCode, ?string $county = null): Builder
    {
        $query = Company::active();

        if ($term !== '') {
            $query->where(function (Builder $q) use ($term) {
                if (preg_match('/^[\d\s\-]{5,15}$/', $term)) {
                    $plain = preg_replace('/[\s\-]/', '', $term);
                    $q->where('organization_number', 'like', $term . '%')
                      ->orWhere('organization_number', 'like', $plain . '%');
                } else {
                    $this->applyNameMatch($q, $term);
                }
            });
        }

        if ($city) {
            $query->where('city', $city);
        }

        if ($sniCode) {
            $query->where('sni_code', $sniCode);
        }

        if ($county) {
            $query->where('county', $county);
        }

        return $query;
    }

    private function applyNameMatch(Builder $query, string $term): void
    {
        $words        = preg_split('/\s+/', $term);
        $hasShortWord = collect($words)->contains(fn ($w) => mb_strlen($w) <= 2);
        $isMysql      = $query->getConnection()->getDriverName() === 'mysql';

        if (! $isMysql || $hasShortWord) {
            $query->where('company_name', 'like', '%' . $term . '%');
            return;
        }

        $safeTerm = implode(' ', array_map(
            fn ($w) => '+' . preg_replace('/[+\-><()*~"@]+/', '', $w) . '*',
            array_filter($words)
        ));

        $query->whereRaw('MATCH(company_name) AGAINST(? IN BOOLEAN MODE)', [$safeTerm]);
    }

    private function markSeen(array &$seenIds, iterable $companies): void
    {
        foreach ($companies as $company) {
            $seenIds[$company->id] = true;
        }
    }

    private function exactTitle(?string $sniCode, ?string $city): string
    {
        return $city ? "Sökresultat i {$city}" : 'Sökresultat';
    }
}
```

- [ ] **Step 4: Run the full test suite to verify it passes**

Run: `php artisan test`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add app/Services/CompanySearchService.php tests/Feature/CompanySearchServiceTest.php
git commit -m "feat: rework search cascade to premium-first tiers with friendly no-match message"
```

---

### Task 3: Fix the controller/view's "tier 0 is always paginated" assumption, render the friendly message

**Files:**
- Modify: `app/Http/Controllers/CompanyController.php:46-50`
- Modify: `resources/views/companies/index.blade.php:100-104,165-169`
- Test: `tests/Feature/CompanySearchControllerTest.php`

**Why this is needed:** `CompanyController::index` currently does `$tiers[0]['companies']->withQueryString()`, and the view checks `$tiers[0]['companies'] instanceof \Illuminate\Contracts\Pagination\Paginator` to decide whether to render pagination links. Both assume the `exact` tier — the only paginated one — is always at index 0. Before this rework that was true (`exact` was always the first tier). After Task 2, `city_premium` can legitimately be tier 0 whenever a city is searched and a premium company matches it, which is a plain `Collection`, not a `Paginator`. This task finds the `exact` tier by its `key` instead of assuming position 0, and wires in the new `no_exact_match_message`.

- [ ] **Step 1: Write the failing tests**

Add these two test methods to `tests/Feature/CompanySearchControllerTest.php` (append to the existing class, don't remove any existing tests):

```php
    public function test_search_page_renders_correctly_when_city_premium_is_the_first_tier(): void
    {
        $premium = Company::factory()->premium()->create([
            'company_name' => 'Västerås Elit Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $response = $this->get('/foretag?' . http_build_query([
            'q'        => 'Anders Måleri',
            'city'     => 'Västerås',
            'industry' => '43341',
        ]));

        $response->assertOk();
        $response->assertSee($premium->company_name);
        $response->assertSee('Anders Måleri AB');
    }

    public function test_friendly_message_shown_when_no_exact_match_but_other_relevant_companies_exist(): void
    {
        Company::factory()->create([
            'company_name' => 'Helt Annat Namn AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $response = $this->get('/foretag?' . http_build_query([
            'q'        => 'Ett Namn Som Inte Finns',
            'city'     => 'Västerås',
            'industry' => '43341',
        ]));

        $response->assertOk();
        $response->assertSee('relevanta företag');
    }
```

- [ ] **Step 2: Run to verify at least one fails**

Run: `php artisan test --filter=CompanySearchControllerTest`
Expected: `test_search_page_renders_correctly_when_city_premium_is_the_first_tier` FAILS — a premium company matching the search now lands in `city_premium` (tier 0), so `$tiers[0]['companies']->withQueryString()` in the controller calls `withQueryString()` on a plain `Collection`, which doesn't have that method, causing a fatal error. `test_friendly_message_shown_when_no_exact_match_but_other_relevant_companies_exist` also FAILS since the view never renders `no_exact_match_message` yet.

- [ ] **Step 3: Fix the controller**

In `app/Http/Controllers/CompanyController.php`, replace:

```php
            } else {
                $result = $searchService->search($search, $city, $industry, (int) $request->input('page', 1), $county);
                $tiers  = $result['tiers'];

                $tiers[0]['companies']->withQueryString();
            }
        }

        return view('companies.index', compact('tiers', 'counties', 'industries', 'isSearching'));
```

with:

```php
            } else {
                $result             = $searchService->search($search, $city, $industry, (int) $request->input('page', 1), $county);
                $tiers              = $result['tiers'];
                $noExactMatchMessage = $result['no_exact_match_message'];

                $exactTier = collect($tiers)->firstWhere('key', 'exact');
                $exactTier['companies']->withQueryString();
            }
        }

        return view('companies.index', compact('tiers', 'counties', 'industries', 'isSearching', 'noExactMatchMessage'));
```

Note `$noExactMatchMessage` needs a default so the view doesn't break when `$isSearching` is false or the county-browse branch runs (neither of those branches sets it). Add this line right after `$tiers = [];` near the top of the method:

```php
        $tiers               = [];
        $noExactMatchMessage = null;
```

(replacing the existing lone `$tiers = [];` line).

- [ ] **Step 4: Fix the view's pagination-detection and add the message**

In `resources/views/companies/index.blade.php`, replace:

```blade
    @unless($anyResults)
    <div class="row g-3">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>{{ __('companies.no_results') }}
            </div>
        </div>
    </div>
    @endunless

    @if(count($tiers) && $tiers[0]['companies'] instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-4 d-flex justify-content-center">
        {{ $tiers[0]['companies']->links('pagination::bootstrap-5') }}
    </div>
    @endif
```

with:

```blade
    @unless($anyResults)
    <div class="row g-3">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>{{ __('companies.no_results') }}
            </div>
        </div>
    </div>
    @endunless

    @php $exactTierForPagination = collect($tiers)->firstWhere('key', 'exact'); @endphp
    @if($exactTierForPagination && $exactTierForPagination['companies'] instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-4 d-flex justify-content-center">
        {{ $exactTierForPagination['companies']->links('pagination::bootstrap-5') }}
    </div>
    @endif
```

Also add the friendly message just above the tiers loop. Replace:

```blade
    @if($isSearching)
    {{-- ── SEARCH RESULTS (tiered) ───────────────────────────────────── --}}

    @php $anyResults = false; @endphp
```

with:

```blade
    @if($isSearching)
    {{-- ── SEARCH RESULTS (tiered) ───────────────────────────────────── --}}

    @if($noExactMatchMessage)
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle me-2"></i>{{ $noExactMatchMessage }}
    </div>
    @endif

    @php $anyResults = false; @endphp
```

- [ ] **Step 5: Run to verify it passes**

Run: `php artisan test --filter=CompanySearchControllerTest`
Expected: all pass (existing 5 tests + the 2 new ones = 7).

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: all pass.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/CompanyController.php resources/views/companies/index.blade.php tests/Feature/CompanySearchControllerTest.php
git commit -m "fix: locate exact tier by key instead of assuming index 0, render friendly no-match message"
```

---

### Task 4: Final verification

- [ ] **Step 1: Run the entire automated suite**

Run: `php artisan test`
Expected: all tests pass except the known pre-existing, unrelated `Tests\Feature\ExampleTest` failure (root `/` route redirects 302, not 200 — unrelated to this work).

- [ ] **Step 2: Manual smoke check**

Using a throwaway company fixture (create via `php artisan tinker`, clean up afterward — do not leave test data in a shared database), run a few real searches through `php artisan serve` and a local HTTP client (or a browser, if available) and confirm:
- A search with a matching city + industry shows tiers in the order `city_premium → exact → city_other → nearby_premium → nearby_other → county_premium → county_other → nationwide_premium → nationwide_other` (only the tiers that actually have results).
- A premium company shows up ahead of a non-premium exact match at the same geography level.
- A search with no exact match, but with companies in other tiers, shows the friendly "Ingen exakt träff, men här är N relevanta företag..." message instead of "Inga företag hittades."
- A search with genuinely zero matches anywhere (very unlikely in a real dataset, but worth trying with a nonsense industry code and name) still shows the old "no results" empty state, not a broken message.

- [ ] **Step 3: Note remaining follow-up (out of scope for this plan)**

Two larger sub-projects remain from the client's Phase 2 brief and are not covered by this plan: the Premium Profile redesign (hero image, gallery, CTA buttons, Google Maps, mobile-optimized "mini website" feel for the six content types already built in the Admin Panel Additions sub-project) and the homepage redesign. Both need their own brainstorm/spec/plan cycle.
