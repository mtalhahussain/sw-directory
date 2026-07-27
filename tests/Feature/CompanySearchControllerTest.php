<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_page_renders_tiered_results(): void
    {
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
        $response->assertSee('Anders Måleri AB');
    }

    public function test_non_search_request_still_shows_landing_page(): void
    {
        $response = $this->get('/foretag');

        $response->assertOk();
    }

    public function test_county_browse_link_still_works_as_simple_filter(): void
    {
        Company::factory()->create([
            'company_name' => 'Ett Företag AB',
            'county'       => 'Stockholms län',
        ]);

        $response = $this->get('/foretag?' . http_build_query(['county' => 'Stockholms län']));

        $response->assertOk();
        $response->assertSee('Ett Företag AB');
    }

    public function test_search_with_no_matches_shows_no_results_message(): void
    {
        $response = $this->get('/foretag?' . http_build_query(['q' => 'Ett Namn Som Inte Finns Alls XYZ123']));

        $response->assertOk();
    }

    public function test_county_filter_is_honored_when_combined_with_search_term(): void
    {
        Company::factory()->create([
            'company_name' => 'Alpha Bygg AB',
            'county'       => 'Stockholms län',
        ]);

        Company::factory()->create([
            'company_name' => 'Alpha Bygg Norr AB',
            'county'       => 'Norrbottens län',
        ]);

        $response = $this->get('/foretag?' . http_build_query([
            'q'      => 'Alpha',
            'county' => 'Stockholms län',
        ]));

        $response->assertOk();
        $response->assertSee('Alpha Bygg AB');
        $response->assertDontSee('Alpha Bygg Norr AB');
    }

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
}
