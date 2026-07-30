<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreeProfileUpsellTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_profile_shows_upsell_banners_and_read_more_link(): void
    {
        $company = Company::factory()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.upsell_basic_profile'));
        $response->assertSee(__('companies.upsell_bottom_title'));
        $response->assertSee(route('pages.show', 'for-foretag'), false);
    }

    public function test_free_profile_shows_kategorier_card(): void
    {
        $company = Company::factory()->create(['industry_description' => 'VVS & Rör']);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.section_categories'));
        $response->assertSee('VVS &amp; Rör', false);
    }

    public function test_free_profile_shows_share_links(): void
    {
        $company = Company::factory()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.section_share'));
        $response->assertSee('facebook.com/sharer', false);
        $response->assertSee('linkedin.com/sharing', false);
    }

    public function test_premium_profile_does_not_show_the_free_tier_share_block(): void
    {
        $company = Company::factory()->premium()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee(__('companies.section_share'));
    }

    public function test_free_profile_shows_a_blurred_locked_map_preview_instead_of_the_interactive_map(): void
    {
        config(['services.google_maps.embed_key' => 'test-key']);

        $company = Company::factory()->create([
            'street_address' => 'Stortorget 12',
            'postal_code'    => '703 61',
            'city'           => 'Örebro',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee('maps/embed/v1/place?key=test-key', false);
        $response->assertSee(__('companies.map_upsell_cta'));
    }
}
