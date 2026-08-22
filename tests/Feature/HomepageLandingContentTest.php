<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageLandingContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_popular_searches_and_company_count(): void
    {
        Company::factory()->create();

        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee(__('companies.popular_searches_title'));
        $response->assertSee(__('companies.trade_electrician'));
        $response->assertSee(__('companies.companies_in_database', ['count' => '1']));
    }

    public function test_landing_page_shows_premium_spotlight_when_premium_companies_exist(): void
    {
        $premium = Company::factory()->premium()->create(['company_name' => 'Spotlight AB']);

        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee(__('companies.premium_spotlight_title'));
        $response->assertSee('Spotlight AB');
    }

    public function test_premium_filter_uses_spotlight_cards_with_only_profile_action(): void
    {
        $premium = Company::factory()->premium()->create([
            'company_name' => 'Premium Result AB',
            'phone' => '08-1234567',
            'website_url' => 'https://example.com',
        ]);

        $response = $this->get('/foretag?premium=1');

        $response->assertOk();
        $response->assertSee('class="spotlight-card h-100"', false);
        $response->assertSee(__('companies.cta_view_profile'));
        $response->assertDontSee(__('companies.cta_call_short'));
        $response->assertDontSee(__('companies.cta_visit_website'));
    }

    public function test_nearby_section_defaults_to_stockholm_and_shows_counts(): void
    {
        Company::factory()->create([
            'city'                     => 'Stockholm',
            'industry_classification'  => 'Elinstallationer',
        ]);

        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee('Stockholm');
        $response->assertSee(__('companies.nearby_title'));
    }

    public function test_nearby_city_dropdown_includes_the_expanded_city_list(): void
    {
        Company::factory()->create();

        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee('value="Sundsvall"', false);
        $response->assertSee('value="Linköping"', false);
        $response->assertSee('value="Borås"', false);
    }

    public function test_nearby_city_switch_changes_displayed_city(): void
    {
        Company::factory()->create(['city' => 'Göteborg']);

        $response = $this->get('/foretag?nearby_city=Göteborg');

        $response->assertOk();
        $response->assertSee('Göteborg');
    }

    public function test_trade_pill_filters_by_industry_classification(): void
    {
        Company::factory()->create([
            'company_name'             => 'Anders Elektriker AB',
            'industry_classification'  => 'Elinstallationer',
        ]);
        Company::factory()->create([
            'company_name'             => 'Ett Måleri AB',
            'industry_classification'  => 'Måleriarbeten',
        ]);

        $response = $this->get('/foretag?' . http_build_query(['trade' => 'Elektriker']));

        $response->assertOk();
        $response->assertSee('Anders Elektriker AB');
        $response->assertDontSee('Ett Måleri AB');
    }

    public function test_trade_and_city_filters_combine_when_a_nearby_you_tile_is_clicked(): void
    {
        Company::factory()->create([
            'company_name'             => 'Elektriker i Stockholm AB',
            'industry_classification'  => 'Elinstallationer',
            'city'                     => 'Stockholm',
        ]);
        Company::factory()->create([
            'company_name'             => 'Elektriker i Uppsala AB',
            'industry_classification'  => 'Elinstallationer',
            'city'                     => 'Uppsala',
        ]);

        $response = $this->get('/foretag?' . http_build_query(['trade' => 'Elektriker', 'city' => 'Stockholm']));

        $response->assertOk();
        $response->assertSee('Elektriker i Stockholm AB');
        $response->assertDontSee('Elektriker i Uppsala AB');
    }

    public function test_search_results_view_does_not_show_landing_only_sections(): void
    {
        Company::factory()->create(['company_name' => 'Sökt Bolag AB']);

        $response = $this->get('/foretag?' . http_build_query(['q' => 'Sökt Bolag']));

        $response->assertOk();
        $response->assertDontSee(__('companies.popular_searches_title'));
    }
}
