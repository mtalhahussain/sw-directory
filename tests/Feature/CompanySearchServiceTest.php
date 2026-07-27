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

    public function test_exact_matches_beyond_the_paginated_page_are_not_duplicated_into_city_other(): void
    {
        // 45 companies all match the exact term/city/industry criteria — well beyond
        // the 20-per-page pagination but well under BROADEN_THRESHOLD (300), so the
        // cascade continues past the exact tier. Only page 1's 20 items get displayed,
        // but all 45 must be excluded from city_other — otherwise the 25 exact matches
        // not shown on page 1 would incorrectly re-appear there.
        $matches = Company::factory()->count(45)->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $exactMatchIds = $matches->pluck('id');

        $cityOtherTier = collect($result['tiers'])->firstWhere('key', 'city_other');

        // No other, differently-named company was created, so with the bug fixed
        // city_other has nothing left to show at all — it must be entirely absent.
        $this->assertNull($cityOtherTier, 'city_other must not resurface companies already matched by the exact tier');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('city_other', $keys);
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
