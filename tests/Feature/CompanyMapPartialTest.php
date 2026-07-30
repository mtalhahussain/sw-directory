<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyMapPartialTest extends TestCase
{
    use RefreshDatabase;

    public function test_premium_profile_renders_the_map_with_full_address(): void
    {
        config(['services.google_maps.embed_key' => 'test-key']);

        $company = Company::factory()->premium()->create([
            'street_address' => 'Stortorget 12',
            'postal_code'    => '703 61',
            'city'           => 'Örebro',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(urlencode($company->full_address), false);
        $response->assertSee('Visa större karta');
        $response->assertSee('maps/embed/v1/place?key=test-key', false);
    }

    public function test_free_profile_renders_a_blurred_non_interactive_map_preview(): void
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
        $response->assertDontSee('Visa större karta');
        $response->assertSee(__('companies.map_upsell_cta'));
        $response->assertSee(__('companies.map_upsell_desc'));
    }
}
