<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CompanyReviewsSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_premium_company_shows_locked_placeholder_and_never_calls_google(): void
    {
        Http::fake();

        $company = Company::factory()->create([
            'is_premium' => false,
            'google_place_id' => 'abc123',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.reviews_upsell_desc'));
        Http::assertNothingSent();
    }

    public function test_premium_company_without_place_id_shows_fallback(): void
    {
        Http::fake();

        $company = Company::factory()->premium()->create(['google_place_id' => null]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.reviews_unavailable'));
        Http::assertNothingSent();
    }

    public function test_premium_company_with_place_id_shows_live_google_rating(): void
    {
        $company = Company::factory()->premium()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.7,
                    'user_ratings_total' => 42,
                    'url' => 'https://maps.google.com/?cid=999',
                    'reviews' => [
                        [
                            'author_name' => 'Erik',
                            'rating' => 5,
                            'text' => 'Toppenservice!',
                            'relative_time_description' => 'en vecka sedan',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('4.7 (42)');
        $response->assertSee('Erik');
        $response->assertSee('Toppenservice!');
    }

    public function test_premium_hero_band_shows_google_rating_when_available(): void
    {
        $company = Company::factory()->premium()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.7,
                    'user_ratings_total' => 42,
                    'url' => 'https://maps.google.com/?cid=999',
                    'reviews' => [],
                ],
            ], 200),
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('4.7 (42 '.__('companies.section_reviews').')');
    }

    public function test_premium_hero_band_hides_rating_when_google_reviews_unavailable(): void
    {
        $company = Company::factory()->premium()->create(['google_place_id' => null]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee('★');
    }

    public function test_premium_company_with_place_id_but_zero_reviews_shows_none_yet_copy(): void
    {
        $company = Company::factory()->premium()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.2,
                    'user_ratings_total' => 10,
                    'url' => 'https://maps.google.com/?cid=999',
                    'reviews' => [],
                ],
            ], 200),
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.reviews_none_yet'));
    }

    public function test_premium_company_shows_fallback_when_google_api_fails(): void
    {
        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'REQUEST_DENIED'], 200),
        ]);

        $company = Company::factory()->premium()->create(['google_place_id' => 'abc123']);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.reviews_unavailable'));
    }
}
