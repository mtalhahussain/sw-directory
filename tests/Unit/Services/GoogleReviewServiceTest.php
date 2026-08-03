<?php

namespace Tests\Unit\Services;

use App\Models\Company;
use App\Services\GoogleReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_unavailable_when_no_place_id_is_set(): void
    {
        Http::fake();

        $company = Company::factory()->create(['google_place_id' => null]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($result['available']);
        Http::assertNothingSent();
    }

    public function test_returns_available_with_rating_and_reviews_on_success(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.5,
                    'user_ratings_total' => 120,
                    'url' => 'https://maps.google.com/?cid=123',
                    'reviews' => [
                        [
                            'author_name' => 'Anna',
                            'rating' => 5,
                            'text' => 'Bra!',
                            'relative_time_description' => 'a week ago',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertTrue($result['available']);
        $this->assertSame(4.5, $result['rating']);
        $this->assertSame(120, $result['total_ratings']);
        $this->assertSame('https://maps.google.com/?cid=123', $result['map_url']);
        $this->assertCount(1, $result['reviews']);
        $this->assertSame('Anna', $result['reviews'][0]['author']);
        $this->assertSame('Bra!', $result['reviews'][0]['text']);
    }

    public function test_returns_unavailable_when_google_status_is_not_ok(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'bad-id']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'NOT_FOUND'], 200),
        ]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($result['available']);
    }

    public function test_returns_unavailable_on_connection_exception(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($result['available']);
    }

    public function test_second_call_uses_cache_and_does_not_call_http_again(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => ['rating' => 4.0, 'user_ratings_total' => 10, 'reviews' => []],
            ], 200),
        ]);

        (new GoogleReviewService)->getReviews($company);
        (new GoogleReviewService)->getReviews($company);

        Http::assertSentCount(1);
    }

    public function test_failed_lookup_is_not_cached_and_retries_next_call(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'UNKNOWN_ERROR'], 500),
        ]);

        (new GoogleReviewService)->getReviews($company);
        (new GoogleReviewService)->getReviews($company);

        Http::assertSentCount(2);
    }
}
