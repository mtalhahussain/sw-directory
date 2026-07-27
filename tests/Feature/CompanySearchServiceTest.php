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

    public function test_broadens_to_same_industry_and_city_when_exact_tier_is_thin(): void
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
        $this->assertContains('same_city', $keys);

        $sameCityTier = collect($result['tiers'])->firstWhere('key', 'same_city');
        $this->assertTrue($sameCityTier['companies']->contains('id', $sameCityDifferentName->id));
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

    public function test_broadens_to_premium_companies_nationwide(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $premiumElsewhere = Company::factory()->premium()->create([
            'company_name' => 'Rikstäckande Måleri AB',
            'city'         => 'Malmö',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $premiumTier = collect($result['tiers'])->firstWhere('key', 'premium');
        $this->assertNotNull($premiumTier);
        $this->assertTrue($premiumTier['companies']->contains('id', $premiumElsewhere->id));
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

    public function test_broadens_past_exact_tier_when_moderate_match_count_is_below_new_threshold(): void
    {
        Company::factory()->count(50)->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertContains('same_city', $keys);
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

        $nearbyTier = collect($result['tiers'])->firstWhere('key', 'nearby');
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

        $countyTier = collect($result['tiers'])->firstWhere('key', 'county');
        $this->assertNotNull($countyTier);
        $this->assertTrue($countyTier['companies']->contains('id', $sameCounty->id));
    }

    public function test_plain_name_search_without_industry_skips_all_broadening_tiers(): void
    {
        Company::factory()->create(['company_name' => 'Unikt Företagsnamn AB']);

        $result = $this->service->search('Unikt Företagsnamn', null, null);

        $this->assertCount(1, $result['tiers']);
        $this->assertEquals('exact', $result['tiers'][0]['key']);
    }

    public function test_search_without_city_skips_same_city_and_nearby_tiers(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', null, '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('same_city', $keys);
        $this->assertNotContains('nearby', $keys);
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

        $nearbyTier = collect($result['tiers'])->firstWhere('key', 'nearby');
        $this->assertNotNull($nearbyTier, 'nearby tier should be populated by the geocoded company');
        $this->assertTrue($nearbyTier['companies']->contains('id', $geocodedNearby->id));
        $this->assertFalse($nearbyTier['companies']->contains('id', $ungeocoded->id));
    }

    public function test_full_cascade_reaches_county_tier_through_genuine_insufficiency_and_preserves_tier_order(): void
    {
        // Tier 1 (exact): 1 match — well under BROADEN_THRESHOLD (10), so cascade continues.
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
            'latitude'     => 59.6099,
            'longitude'    => 16.5448,
        ]);

        // Tier 2 (same_city): 2 companies, same city + industry but different name so they
        // don't land in the exact tier. Running total (1 + 2 = 3) still under 10.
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

        // Tier 3 (premium): 1 nationwide premium company, different city. Running total 3 + 1 = 4.
        $premium = Company::factory()->premium()->create([
            'company_name' => 'Rikstäckande Måleri AB',
            'city'         => 'Malmö',
            'county'       => 'Skåne län',
            'sni_code'     => '43341',
        ]);

        // Tier 4 (nearby): 1 geocoded company within 25km of the Västerås centroid,
        // in a different city. Running total 4 + 1 = 5.
        $nearby = Company::factory()->create([
            'company_name' => 'Hallsta Måleri AB',
            'city'         => 'Hallstahammar',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
            'latitude'     => 59.6167,
            'longitude'    => 16.2167,
        ]);

        // Tier 5 (county): 1 same-county, different-city company. Running total stays at 5,
        // well under 10 at every gate, so the cascade must genuinely reach county.
        $county = Company::factory()->create([
            'company_name' => 'Sala Måleri AB',
            'city'         => 'Sala',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        // Issue 3: tier order must match the exact relative order produced by the cascade.
        $keys = array_column($result['tiers'], 'key');
        $this->assertEquals(['exact', 'same_city', 'premium', 'nearby', 'county'], $keys);

        // Issue 2: every tier must genuinely contain the company placed there.
        $tiersByKey = collect($result['tiers'])->keyBy('key');

        $this->assertTrue($tiersByKey['same_city']['companies']->contains('id', $sameCity1->id));
        $this->assertTrue($tiersByKey['same_city']['companies']->contains('id', $sameCity2->id));
        $this->assertTrue($tiersByKey['premium']['companies']->contains('id', $premium->id));
        $this->assertTrue($tiersByKey['nearby']['companies']->contains('id', $nearby->id));
        $this->assertTrue($tiersByKey['county']['companies']->contains('id', $county->id));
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
        $this->assertNotContains('nearby', $keys);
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
}
